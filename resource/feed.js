// Course "class board": likes, comments, post menus, the media viewer,
// Posts/Media tabs and the new-post composer.
// Used by content/messages/course.php (endpoints are relative to that page).
(() => {
  const feed = document.getElementById('feed');
  if (!feed) return;

  const postJSON = async (url, data) => (await fetch(url, { method: 'POST', body: data })).json();
  const formData = obj => {
    const fd = new FormData();
    Object.entries(obj).forEach(([k, v]) => fd.append(k, v));
    return fd;
  };
  const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;
  const restart = (el, cls) => {
    el.classList.remove(cls);
    void el.offsetWidth;
    el.classList.add(cls);
  };

  // "Read more" only when the caption is actually cut off
  function initPost(post) {
    post.querySelectorAll('.caption-text').forEach(text => {
      if (text.scrollHeight > text.clientHeight + 1) text.parentElement.querySelector('.caption-more').classList.remove('hidden');
    });
  }
  feed.querySelectorAll('.post').forEach(initPost);

  // ------------------------------------------------------------------- Likes
  const HEART = '<svg viewBox="0 0 24 24" class="h-3 w-3 fill-current"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';

  function renderLike(btn, liked, count) {
    const stat = btn.closest('.post').querySelector('.likes-stat');
    btn.classList.toggle('liked', liked);
    btn.classList.toggle('text-rose-600', liked);
    btn.querySelector('.heart-icon').classList.toggle('fill-current', liked);
    btn.querySelector('.like-label').textContent = liked ? 'Liked' : 'Like';
    stat.dataset.likes = count;
    stat.innerHTML = count ?
      `<span class="grid h-5 w-5 place-items-center rounded-full bg-gradient-to-br from-rose-400 to-rose-600 text-white shadow-sm">${HEART}</span><span>${count}</span>` :
      '<span>No likes yet</span>';
  }

  function sparkle(btn) {
    const colors = ['#f43f5e', '#f59e0b', '#6366f1', '#10b981', '#ec4899', '#0ea5e9'];
    const heart = btn.querySelector('.heart-icon').getBoundingClientRect();
    const box = btn.getBoundingClientRect();
    colors.forEach((c, i) => {
      const s = document.createElement('span');
      s.className = 'like-spark';
      s.style.background = c;
      s.style.left = (heart.left - box.left + heart.width / 2) + 'px';
      s.style.top = (heart.top - box.top + heart.height / 2) + 'px';
      s.style.setProperty('--a', `${i * 60 + 15}deg`);
      btn.appendChild(s);
      setTimeout(() => s.remove(), 650);
    });
  }

  async function toggleLike(btn) {
    const stat = btn.closest('.post').querySelector('.likes-stat');
    const liked = !btn.classList.contains('liked');
    const before = +stat.dataset.likes;
    renderLike(btn, liked, Math.max(0, before + (liked ? 1 : -1)));
    restart(btn.querySelector('.heart-icon'), 'pop');
    if (liked) sparkle(btn);
    const data = await postJSON('like.php', formData({ post_id: btn.dataset.like })).catch(() => null);
    if (data?.success) {
      renderLike(btn, data.liked, data.count);
    } else {
      renderLike(btn, !liked, before);
      UI.toast('Could not update like', 'error');
    }
  }

  // ------------------------------------------------------------ Media viewer
  const viewer = document.getElementById('viewer');
  const stage = document.getElementById('viewerStage');
  const thumbs = document.getElementById('viewerThumbs');
  let items = [], at = 0;

  function showItem(i) {
    at = (i + items.length) % items.length;
    const it = items[at];
    stage.innerHTML = it.type === 'video' ?
      `<video src="${it.src}" class="enter max-h-full max-w-full rounded-xl" controls autoplay playsinline></video>` :
      `<img src="${it.src}" alt="" class="enter max-h-full max-w-full select-none rounded-xl object-contain shadow-2xl" draggable="false">`;
    requestAnimationFrame(() => stage.firstElementChild.classList.remove('enter'));
    document.getElementById('viewerCount').textContent = items.length > 1 ? `· ${at + 1} of ${items.length}` : '';
    ['viewerPrev', 'viewerNext'].forEach(id => document.getElementById(id).classList.toggle('hidden', items.length < 2));
    thumbs.innerHTML = items.length < 2 ? '' : items.map((m, j) => `
      <button type="button" data-thumb="${j}" class="relative h-14 w-14 shrink-0 overflow-hidden rounded-lg transition ${j === at ? 'ring-2 ring-white' : 'opacity-50 hover:opacity-100'}">
        ${m.type === 'video' ? `<video src="${m.src}#t=0.1" muted class="h-full w-full object-cover"></video><span class="absolute inset-0 grid place-items-center text-xs">▶</span>` : `<img src="${m.src}" alt="" class="h-full w-full object-cover">`}
      </button>`).join('');
  }

  function openViewer(post, index) {
    items = JSON.parse(post.dataset.media || '[]');
    if (!items.length) return;
    document.getElementById('viewerAuthor').textContent = post.dataset.author;
    showItem(index);
    viewer.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeViewer() {
    viewer.classList.remove('open');
    document.body.style.overflow = '';
    setTimeout(() => stage.innerHTML = '', 250);
  }

  document.getElementById('viewerClose').addEventListener('click', closeViewer);
  document.getElementById('viewerPrev').addEventListener('click', () => showItem(at - 1));
  document.getElementById('viewerNext').addEventListener('click', () => showItem(at + 1));
  thumbs.addEventListener('click', e => {
    const t = e.target.closest('[data-thumb]');
    if (t) showItem(+t.dataset.thumb);
  });
  viewer.addEventListener('click', e => {
    if (e.target === viewer || e.target === stage) closeViewer();
  });
  document.addEventListener('keydown', e => {
    if (!viewer.classList.contains('open')) return;
    if (e.key === 'Escape') closeViewer();
    if (e.key === 'ArrowLeft' && items.length > 1) showItem(at - 1);
    if (e.key === 'ArrowRight' && items.length > 1) showItem(at + 1);
  });
  // Swipe on touch screens
  let swipeX = null;
  stage.addEventListener('pointerdown', e => swipeX = e.clientX);
  stage.addEventListener('pointerup', e => {
    if (swipeX === null || items.length < 2) return;
    const dx = e.clientX - swipeX;
    swipeX = null;
    if (Math.abs(dx) > 50) showItem(at + (dx < 0 ? 1 : -1));
  });

  // ------------------------------------------------- Clicks (event delegation)
  const closeMenus = () => document.querySelectorAll('.post-menu.open').forEach(m => m.classList.remove('open'));
  document.addEventListener('click', e => {
    if (!e.target.closest('.post-menu, [data-post-menu]')) closeMenus();
  });

  function updateCommentCount(post, delta) {
    const count = post.querySelector('.comment-count');
    const n = Math.max(0, +count.dataset.n + delta);
    count.dataset.n = n;
    count.textContent = plural(n, 'comment');
  }

  feed.addEventListener('click', async e => {
    const likeBtn = e.target.closest('[data-like]');
    if (likeBtn) return toggleLike(likeBtn);

    const tile = e.target.closest('[data-lightbox]');
    if (tile) return openViewer(tile.closest('.post'), +tile.dataset.lightbox);

    const menuBtn = e.target.closest('[data-post-menu]');
    if (menuBtn) {
      const menu = menuBtn.parentElement.querySelector('.post-menu');
      const wasOpen = menu.classList.contains('open');
      closeMenus();
      menu.classList.toggle('open', !wasOpen);
      return;
    }

    const share = e.target.closest('[data-copy-link]');
    if (share) {
      closeMenus();
      const url = location.origin + location.pathname + location.search + '#' + share.closest('.post').id;
      if (navigator.share && matchMedia('(pointer: coarse)').matches) return navigator.share({ url }).catch(() => {});
      try {
        await navigator.clipboard.writeText(url);
        UI.toast('Link copied 🔗', 'success');
      } catch (_) {
        prompt('Copy this link:', url);
      }
      return;
    }

    const more = e.target.closest('.caption-more');
    if (more) {
      more.parentElement.querySelector('.caption-text').classList.remove('line-clamp-4');
      more.remove();
      return;
    }

    const commentsBtn = e.target.closest('[data-comments]');
    if (commentsBtn) {
      const panel = commentsBtn.closest('.post').querySelector('.comments-panel');
      panel.classList.toggle('open');
      if (panel.classList.contains('open')) setTimeout(() => panel.querySelector('input[name=comment]').focus(), 250);
      return;
    }

    const delBtn = e.target.closest('[data-delete-comment]');
    if (delBtn && confirm('Delete this comment?')) {
      const data = await postJSON('comment.php', formData({ action: 'delete', comment_id: delBtn.dataset.deleteComment })).catch(() => null);
      if (!data?.success) return UI.toast('Could not delete comment', 'error');
      const comment = delBtn.closest('.comment');
      updateCommentCount(delBtn.closest('.post'), -1);
      comment.style.opacity = 0;
      comment.style.transform = 'translateX(12px)';
      setTimeout(() => comment.remove(), 300);
    }
  });

  feed.addEventListener('submit', async e => {
    const form = e.target.closest('.comment-form');
    if (!form) return;
    e.preventDefault();
    const input = form.querySelector('input[name=comment]');
    if (!input.value.trim()) return;
    input.disabled = true;
    const data = await postJSON('comment.php', formData({ post_id: form.dataset.postId, comment: input.value })).catch(() => null);
    input.disabled = false;
    if (!data?.success) return UI.toast(data?.error || 'Could not post comment', 'error');

    const post = form.closest('.post');
    const list = post.querySelector('.comment-list');
    list.insertAdjacentHTML('beforeend', data.html);
    const el = list.lastElementChild;
    el.classList.add('reveal');
    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.add('in')));
    updateCommentCount(post, 1);
    input.value = '';
    input.focus();
  });

  // ------------------------------------------------------ Posts / Media tabs
  const grid = document.getElementById('grid');
  function showView(view) {
    feed.classList.toggle('hidden', view !== 'feed');
    grid?.classList.toggle('hidden', view !== 'grid');
    document.querySelectorAll('[data-view]').forEach(t => t.classList.toggle('active', t.dataset.view === view));
    if (view === 'grid') feed.querySelectorAll('video').forEach(v => v.pause());
  }

  function focusPost(id) {
    const post = document.getElementById('post-' + id);
    if (!post) return;
    showView('feed');
    post.scrollIntoView({ behavior: 'smooth', block: 'center' });
    restart(post, 'highlight');
    setTimeout(() => post.classList.remove('highlight'), 2000);
  }

  document.querySelectorAll('[data-view]').forEach(t => t.addEventListener('click', () => showView(t.dataset.view)));
  grid?.addEventListener('click', e => {
    const tile = e.target.closest('[data-gallery-post]');
    if (tile) openViewer(document.getElementById('post-' + tile.dataset.galleryPost), +tile.dataset.index);
  });
  if (/^#post-\d+$/.test(location.hash)) setTimeout(() => focusPost(location.hash.slice(6)), 400);

  // ---------------------------------------------------------------- Composer
  const postForm = document.getElementById('postForm');
  if (!postForm) return;

  const MAX_FILES = 10;
  const input = document.getElementById('mediaInput');
  const editor = document.getElementById('mediaEditor');
  const strip = document.getElementById('thumbStrip');
  const caption = document.getElementById('captionInput');
  const progress = document.getElementById('uploadProgress');
  const submitBtn = document.getElementById('submitPost');
  let picked = []; // { file, url, type, w, h }

  function addFiles(list) {
    for (const file of list) {
      if (!/^(image|video)\//.test(file.type)) {
        UI.toast(`"${file.name}" is not a photo or video`, 'error');
        continue;
      }
      if (picked.length >= MAX_FILES) {
        UI.toast(`Up to ${MAX_FILES} photos/videos per post`, 'error');
        break;
      }
      const item = { file, url: URL.createObjectURL(file), type: file.type.startsWith('video') ? 'video' : 'image', w: 0, h: 0 };
      if (item.type === 'video') {
        const probe = document.createElement('video');
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => {
          item.w = probe.videoWidth;
          item.h = probe.videoHeight;
        };
        probe.src = item.url;
      }
      picked.push(item);
    }
    renderComposer();
  }

  function renderComposer() {
    editor.classList.toggle('hidden', picked.length === 0);
    document.getElementById('mediaCount').textContent = picked.length ? `${picked.length}/${MAX_FILES}` : '';
    strip.innerHTML = picked.map((p, i) => `
      <div class="group relative aspect-square overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
        ${p.type === 'video' ? `<video src="${p.url}#t=0.1" muted class="h-full w-full object-cover"></video><span class="pointer-events-none absolute inset-0 grid place-items-center"><span class="grid h-7 w-7 place-items-center rounded-full bg-white/90 text-[10px] text-slate-900">▶</span></span>` : `<img src="${p.url}" alt="" class="h-full w-full object-cover">`}
        <button type="button" data-remove="${i}" class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-slate-900/70 text-sm leading-none text-white opacity-0 transition hover:bg-rose-600 group-hover:opacity-100 focus:opacity-100" aria-label="Remove">×</button>
      </div>`).join('') +
      (picked.length && picked.length < MAX_FILES ? `<label for="mediaInput" class="grid aspect-square cursor-pointer place-items-center rounded-xl border-2 border-dashed border-slate-300 text-2xl text-slate-400 transition hover:border-brand-400 hover:text-brand-500" title="Add more">+</label>` : '');
  }

  function resetComposer() {
    picked.forEach(p => URL.revokeObjectURL(p.url));
    picked = [];
    postForm.reset();
    document.getElementById('captionCount').textContent = '0';
    progress.classList.add('hidden');
    progress.firstElementChild.style.width = '0';
    renderComposer();
  }

  input.addEventListener('change', () => {
    addFiles(input.files);
    input.value = '';
  });
  strip.addEventListener('click', e => {
    const remove = e.target.closest('[data-remove]');
    if (!remove) return;
    const [gone] = picked.splice(+remove.dataset.remove, 1);
    URL.revokeObjectURL(gone.url);
    renderComposer();
  });
  caption.addEventListener('input', () => {
    document.getElementById('captionCount').textContent = caption.value.length.toLocaleString();
    caption.style.height = 'auto';
    caption.style.height = Math.min(caption.scrollHeight, 260) + 'px';
  });

  // Drag & drop anywhere on the composer
  const panel = postForm.closest('.modal-panel');
  const hint = document.getElementById('dropHint');
  ['dragenter', 'dragover'].forEach(ev => panel.addEventListener(ev, e => {
    e.preventDefault();
    panel.classList.add('drop-active');
    hint.classList.remove('hidden');
  }));
  ['dragleave', 'drop'].forEach(ev => panel.addEventListener(ev, e => {
    e.preventDefault();
    if (ev === 'drop' || !panel.contains(e.relatedTarget)) {
      panel.classList.remove('drop-active');
      hint.classList.add('hidden');
    }
  }));
  panel.addEventListener('drop', e => addFiles(e.dataTransfer.files));

  document.getElementById('openComposerMedia')?.addEventListener('click', () => {
    UI.openModal('postModal');
    input.click();
  });

  postForm.addEventListener('submit', e => {
    e.preventDefault();
    if (!caption.value.trim() && !picked.length) {
      restart(caption, 'shake');
      return UI.toast('Write something or attach a photo/video', 'error');
    }
    const fd = new FormData(postForm);
    picked.forEach(p => {
      fd.append('media[]', p.file);
      fd.append('video_w[]', p.w);
      fd.append('video_h[]', p.h);
    });

    const label = submitBtn.querySelector('span');
    submitBtn.disabled = true;
    label.textContent = picked.length ? 'Uploading…' : 'Posting…';
    progress.classList.remove('hidden');
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'platform_post.php');
    xhr.upload.onprogress = ev => {
      if (ev.lengthComputable) progress.firstElementChild.style.width = (ev.loaded / ev.total * 100) + '%';
    };
    xhr.onloadend = () => {
      submitBtn.disabled = false;
      label.textContent = 'Post';
      let data = null;
      try {
        data = JSON.parse(xhr.responseText);
      } catch (_) {}
      if (!data?.success) {
        progress.classList.add('hidden');
        return UI.toast(data?.error || 'Upload failed, please try again', 'error');
      }

      document.getElementById('emptyFeed')?.remove();
      feed.insertAdjacentHTML('afterbegin', data.html);
      const post = feed.firstElementChild;
      initPost(post);
      post.classList.add('reveal');
      requestAnimationFrame(() => requestAnimationFrame(() => post.classList.add('in')));
      if (data.gallery) {
        document.getElementById('gridTiles').insertAdjacentHTML('afterbegin', data.gallery);
        document.getElementById('gridEmpty').classList.add('hidden');
        const count = document.getElementById('gridCount');
        count.textContent = +count.textContent + data.media_count;
      }
      showView('feed');
      UI.closeModal('postModal');
      resetComposer();
      UI.toast('Posted! 🎉', 'success');
      post.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };
    xhr.send(fd);
  });
})();
