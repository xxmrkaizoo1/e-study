-- Sample data for E-Belajar. Run after study.sql:
--   mysql -uroot < seed.sql
-- Safe to run more than once: users are skipped if they exist, and posts /
-- chat messages are only added when those tables are still empty.
-- All sample students use the password: password123

USE estudy;

INSERT IGNORE INTO users (username, email, password, profile_pic, email_verified) VALUES
  ('Aisyah', 'aisyah@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_aisyah.svg', 1),
  ('Hafiz', 'hafiz@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_hafiz.svg', 1),
  ('Mei Ling', 'meiling@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_meiling.svg', 1),
  ('Arjun', 'arjun@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_arjun.svg', 1),
  ('Nurul', 'nurul@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_nurul.svg', 1),
  ('Daniel', 'daniel@estudy.com', '$2y$10$Tty9.X8leByG2KWCSkCHDOX3y/TU6rroRsoIki7aPb8OQMahbzpL6', 'avatar_daniel.svg', 1);

SET @aisyah = (SELECT id FROM users WHERE email = 'aisyah@estudy.com');
SET @hafiz = (SELECT id FROM users WHERE email = 'hafiz@estudy.com');
SET @meiling = (SELECT id FROM users WHERE email = 'meiling@estudy.com');
SET @arjun = (SELECT id FROM users WHERE email = 'arjun@estudy.com');
SET @nurul = (SELECT id FROM users WHERE email = 'nurul@estudy.com');
SET @daniel = (SELECT id FROM users WHERE email = 'daniel@estudy.com');
SET @admin = (SELECT id FROM admin ORDER BY id LIMIT 1);

SET @innovation = (SELECT id FROM chat_rooms WHERE slug = 'innovation');
SET @curriculum = (SELECT id FROM chat_rooms WHERE slug = 'curriculum');
SET @projects = (SELECT id FROM chat_rooms WHERE slug = 'projects');
SET @general = (SELECT id FROM chat_rooms WHERE slug = 'general');

-- ---------------------------------------------------------------- Chat rooms
SET @seed_chat = (SELECT COUNT(*) = 0 FROM chat_messages);

INSERT INTO chat_messages (room_id, account_id, account_type, message, created_at)
SELECT * FROM (VALUES
  -- General Talk
  ROW(@general, @hafiz, 'user', 'Hi everyone! 👋 Just joined E-Belajar.', NOW() - INTERVAL 26 HOUR),
  ROW(@general, @meiling, 'user', 'Welcome Hafiz! Which class are you in?', NOW() - INTERVAL 1555 MINUTE),
  ROW(@general, @hafiz, 'user', 'Computer System, semester 2 😄', NOW() - INTERVAL 1550 MINUTE),
  ROW(@general, @arjun, 'user', 'Same here! Anyone going to the library tomorrow?', NOW() - INTERVAL 1530 MINUTE),
  ROW(@general, @nurul, 'user', 'I''ll be there after 2pm, we can study together 📚', NOW() - INTERVAL 1525 MINUTE),
  ROW(@general, @arjun, 'user', 'Deal! See you there', NOW() - INTERVAL 1524 MINUTE),
  ROW(@general, @admin, 'admin', 'Reminder: the computer lab will be closed this Friday for maintenance. Please plan your assignments early.', NOW() - INTERVAL 180 MINUTE),
  ROW(@general, @daniel, 'user', 'Noted, thanks sir 🙏', NOW() - INTERVAL 175 MINUTE),
  ROW(@general, @aisyah, 'user', 'Anyone has the link for the online class later?', NOW() - INTERVAL 40 MINUTE),
  ROW(@general, @meiling, 'user', 'It''s in the Computer course feed, posted by admin 👍', NOW() - INTERVAL 38 MINUTE),
  ROW(@general, @aisyah, 'user', 'Found it, thanks Mei Ling! ❤️', NOW() - INTERVAL 37 MINUTE),

  -- Innovation Discuss
  ROW(@innovation, @arjun, 'user', 'Has anyone tried building something with AI APIs? Thinking about it for my final year project 🤖', NOW() - INTERVAL 2 DAY),
  ROW(@innovation, @daniel, 'user', 'Yes! I made a small chatbot that answers FAQ for our faculty. Super fun to build.', NOW() - INTERVAL 2870 MINUTE),
  ROW(@innovation, @nurul, 'user', 'What about IoT? A smart attendance system using RFID + ESP32 💡', NOW() - INTERVAL 2860 MINUTE),
  ROW(@innovation, @arjun, 'user', 'That''s a good one, cheap to build too', NOW() - INTERVAL 2855 MINUTE),
  ROW(@innovation, @admin, 'admin', 'Great ideas everyone. If you store student data, remember to think about privacy and security. It is part of the marking scheme.', NOW() - INTERVAL 1440 MINUTE),
  ROW(@innovation, @meiling, 'user', 'Solar powered phone charging station for the campus? ☀️🔋', NOW() - INTERVAL 300 MINUTE),
  ROW(@innovation, @hafiz, 'user', '+1 for the attendance system, I can help with the hardware side 💪', NOW() - INTERVAL 95 MINUTE),

  -- Curriculum Discuss
  ROW(@curriculum, @nurul, 'user', 'Is chapter 4 (Normalization) included in the midterm?', NOW() - INTERVAL 30 HOUR),
  ROW(@curriculum, @admin, 'admin', 'Yes, chapters 1 to 4. Focus on 1NF, 2NF and 3NF with examples.', NOW() - INTERVAL 1790 MINUTE),
  ROW(@curriculum, @aisyah, 'user', 'Can someone explain the difference between 2NF and 3NF in simple words? 😅', NOW() - INTERVAL 1700 MINUTE),
  ROW(@curriculum, @daniel, 'user', '2NF = no column depends on only PART of the key.\n3NF = no non-key column depends on another non-key column.', NOW() - INTERVAL 1690 MINUTE),
  ROW(@curriculum, @aisyah, 'user', 'Ohh that makes sense now, thanks Daniel! 🙌', NOW() - INTERVAL 1685 MINUTE),
  ROW(@curriculum, @hafiz, 'user', 'Also don''t forget the SQL JOIN exercises, the lecturer said they will come out', NOW() - INTERVAL 240 MINUTE),
  ROW(@curriculum, @meiling, 'user', 'I made a summary sheet, will upload it to the feed tonight ✅', NOW() - INTERVAL 230 MINUTE),

  -- Projects & Ideas
  ROW(@projects, @daniel, 'user', 'Just finished my portfolio website with PHP + MySQL 🎉 https://example.com', NOW() - INTERVAL 20 HOUR),
  ROW(@projects, @meiling, 'user', 'Looks clean! How did you do the login?', NOW() - INTERVAL 1190 MINUTE),
  ROW(@projects, @daniel, 'user', 'Sessions + password_hash(). Never store plain passwords 😉', NOW() - INTERVAL 1185 MINUTE),
  ROW(@projects, @arjun, 'user', 'Looking for 2 teammates for the inventory system project. Need someone good at UI 🎨', NOW() - INTERVAL 150 MINUTE),
  ROW(@projects, @aisyah, 'user', 'I''m interested! I like doing the design part', NOW() - INTERVAL 140 MINUTE),
  ROW(@projects, @nurul, 'user', 'Count me in too if there''s still a slot', NOW() - INTERVAL 135 MINUTE),
  ROW(@projects, @arjun, 'user', 'Perfect, let''s meet Thursday 3pm at the lab 🚀', NOW() - INTERVAL 130 MINUTE)
) AS v (room_id, account_id, account_type, message, created_at)
WHERE @seed_chat;

-- ------------------------------------------------------ Computer course feed
SET @seed_posts = (SELECT COUNT(*) = 0 FROM posts);

INSERT INTO posts (poster_id, poster_type, content, created_at)
SELECT * FROM (VALUES
  ROW(@admin, 'admin', '📢 Welcome to the Computer course group!\nUse this feed for questions, sharing notes and announcements. Be respectful and help each other 🙌', NOW() - INTERVAL 3 DAY),
  ROW(@admin, 'admin', 'Reminder: Assignment 2 (ERD + SQL) is due next Friday at 11:59pm. Submit through the portal.', NOW() - INTERVAL 1 DAY),
  ROW(@meiling, 'user', 'Here is my summary for Normalization (1NF → 3NF). Hope it helps for the midterm! 📚\n\n1NF: atomic values, no repeating groups\n2NF: 1NF + no partial dependency\n3NF: 2NF + no transitive dependency', NOW() - INTERVAL 5 HOUR),
  ROW(@hafiz, 'user', 'Anyone else getting "Access denied for user root" in Laragon? 😩', NOW() - INTERVAL 2 HOUR)
) AS v (poster_id, poster_type, content, created_at)
WHERE @seed_posts;

SET @computer = (SELECT id FROM courses WHERE slug = 'computer');
SET @welding = (SELECT id FROM courses WHERE slug = 'welding');
SET @electrical = (SELECT id FROM courses WHERE slug = 'electrical');
UPDATE posts SET course_id = @computer WHERE course_id IS NULL;

SET @p_welcome = (SELECT id FROM posts WHERE content LIKE '📢 Welcome to the Computer course%' LIMIT 1);
SET @p_assign = (SELECT id FROM posts WHERE content LIKE 'Reminder: Assignment 2%' LIMIT 1);
SET @p_summary = (SELECT id FROM posts WHERE content LIKE 'Here is my summary%' LIMIT 1);
SET @p_error = (SELECT id FROM posts WHERE content LIKE 'Anyone else getting%' LIMIT 1);

INSERT INTO comments (post_id, account_id, account_type, comment, created_at)
SELECT * FROM (VALUES
  ROW(@p_welcome, @nurul, 'user', 'Thank you sir! Excited for this semester 😄', NOW() - INTERVAL 70 HOUR),
  ROW(@p_assign, @arjun, 'user', 'Is it individual or group work?', NOW() - INTERVAL 22 HOUR),
  ROW(@p_assign, @admin, 'admin', 'Individual for this one.', NOW() - INTERVAL 21 HOUR),
  ROW(@p_summary, @aisyah, 'user', 'Thank you Mei Ling! Super helpful ❤️', NOW() - INTERVAL 4 HOUR),
  ROW(@p_summary, @nurul, 'user', 'Bookmarked 📌', NOW() - INTERVAL 3 HOUR),
  ROW(@p_error, @daniel, 'user', 'Check config.php. Laragon''s root user has no password by default, so leave it empty.', NOW() - INTERVAL 100 MINUTE),
  ROW(@p_error, @hafiz, 'user', 'That was it, thank you!! 🙏', NOW() - INTERVAL 90 MINUTE)
) AS v (post_id, account_id, account_type, comment, created_at)
WHERE @seed_posts;

INSERT IGNORE INTO likes (post_id, account_id, account_type)
SELECT * FROM (VALUES
  ROW(@p_welcome, @aisyah, 'user'), ROW(@p_welcome, @hafiz, 'user'), ROW(@p_welcome, @meiling, 'user'),
  ROW(@p_welcome, @arjun, 'user'), ROW(@p_welcome, @nurul, 'user'), ROW(@p_welcome, @daniel, 'user'),
  ROW(@p_assign, @meiling, 'user'), ROW(@p_assign, @daniel, 'user'), ROW(@p_assign, @nurul, 'user'),
  ROW(@p_summary, @aisyah, 'user'), ROW(@p_summary, @hafiz, 'user'), ROW(@p_summary, @arjun, 'user'),
  ROW(@p_summary, @nurul, 'user'), ROW(@p_summary, @daniel, 'user'), ROW(@p_summary, @admin, 'admin'),
  ROW(@p_error, @daniel, 'user'), ROW(@p_error, @arjun, 'user')
) AS v (post_id, account_id, account_type)
WHERE @seed_posts;

-- ------------------------------------------------------- Course memberships
INSERT IGNORE INTO course_members (course_id, account_id, account_type, joined_at)
SELECT * FROM (VALUES
  ROW(@computer, @admin, 'admin', NOW() - INTERVAL 10 DAY),
  ROW(@computer, @aisyah, 'user', NOW() - INTERVAL 9 DAY), ROW(@computer, @hafiz, 'user', NOW() - INTERVAL 2 DAY),
  ROW(@computer, @meiling, 'user', NOW() - INTERVAL 8 DAY), ROW(@computer, @arjun, 'user', NOW() - INTERVAL 7 DAY),
  ROW(@computer, @nurul, 'user', NOW() - INTERVAL 6 DAY), ROW(@computer, @daniel, 'user', NOW() - INTERVAL 5 DAY),
  ROW(@welding, @admin, 'admin', NOW() - INTERVAL 10 DAY),
  ROW(@welding, @hafiz, 'user', NOW() - INTERVAL 4 DAY), ROW(@welding, @arjun, 'user', NOW() - INTERVAL 3 DAY),
  ROW(@welding, @nurul, 'user', NOW() - INTERVAL 3 DAY),
  ROW(@electrical, @admin, 'admin', NOW() - INTERVAL 10 DAY),
  ROW(@electrical, @daniel, 'user', NOW() - INTERVAL 4 DAY), ROW(@electrical, @meiling, 'user', NOW() - INTERVAL 3 DAY),
  ROW(@electrical, @aisyah, 'user', NOW() - INTERVAL 1 DAY)
) AS v (course_id, account_id, account_type, joined_at);

-- ---------------------------------------------- Welding & Electrical feeds
SET @seed_courses = (SELECT COUNT(*) = 0 FROM posts WHERE course_id IN (@welding, @electrical));

INSERT INTO posts (course_id, poster_id, poster_type, content, created_at)
SELECT * FROM (VALUES
  ROW(@welding, @admin, 'admin', '🔥 Welcome to the Welding group!\nSafety first: always wear your helmet, gloves and apron in the workshop. No exceptions.', NOW() - INTERVAL 2 DAY),
  ROW(@welding, @hafiz, 'user', 'First time doing a MIG fillet weld today. Any tips to stop the wire from sticking to the tip? 😅', NOW() - INTERVAL 20 HOUR),
  ROW(@welding, @arjun, 'user', 'Practice piece from today: 3 passes on a T-joint. Penetration looks better than last week 💪 Feedback welcome!', NOW() - INTERVAL 6 HOUR),
  ROW(@welding, @nurul, 'user', 'Reminder: the TIG practical assessment is next Wednesday. Bring your logbook ✅', NOW() - INTERVAL 3 HOUR),
  ROW(@electrical, @admin, 'admin', '⚡ Revise the wire colour codes before the practical test:\nBrown = Live\nBlue = Neutral\nGreen/Yellow = Earth', NOW() - INTERVAL 1 DAY),
  ROW(@electrical, @daniel, 'user', 'Why do we need an RCD if we already have an MCB? 🤔', NOW() - INTERVAL 8 HOUR),
  ROW(@electrical, @meiling, 'user', 'Finally got all my multimeter readings right on the continuity test 🎉', NOW() - INTERVAL 2 HOUR)
) AS v (course_id, poster_id, poster_type, content, created_at)
WHERE @seed_courses;

SET @w_welcome = (SELECT id FROM posts WHERE content LIKE '🔥 Welcome to the Welding group%' LIMIT 1);
SET @w_mig = (SELECT id FROM posts WHERE content LIKE 'First time doing a MIG%' LIMIT 1);
SET @w_tjoint = (SELECT id FROM posts WHERE content LIKE 'Practice piece from today%' LIMIT 1);
SET @w_tig = (SELECT id FROM posts WHERE content LIKE 'Reminder: the TIG%' LIMIT 1);
SET @e_codes = (SELECT id FROM posts WHERE content LIKE '⚡ Revise the wire colour codes%' LIMIT 1);
SET @e_rcd = (SELECT id FROM posts WHERE content LIKE 'Why do we need an RCD%' LIMIT 1);
SET @e_meter = (SELECT id FROM posts WHERE content LIKE 'Finally got all my multimeter%' LIMIT 1);

INSERT INTO comments (post_id, account_id, account_type, comment, created_at)
SELECT * FROM (VALUES
  ROW(@w_mig, @arjun, 'user', 'Check your stick-out, keep it around 10mm. And match the wire speed to the voltage.', NOW() - INTERVAL 19 HOUR),
  ROW(@w_mig, @admin, 'admin', 'Also clean the base metal properly. Rust and paint cause a lot of spatter.', NOW() - INTERVAL 18 HOUR),
  ROW(@w_mig, @hafiz, 'user', 'Will try tomorrow, thanks both 🙏', NOW() - INTERVAL 17 HOUR),
  ROW(@w_tjoint, @nurul, 'user', 'Nice and even bead! 👏', NOW() - INTERVAL 5 HOUR),
  ROW(@w_tig, @hafiz, 'user', 'Thanks for the reminder!', NOW() - INTERVAL 2 HOUR),
  ROW(@e_rcd, @meiling, 'user', 'The MCB protects the cable from overload and short circuits. The RCD protects PEOPLE from electric shock by detecting leakage current.', NOW() - INTERVAL 7 HOUR),
  ROW(@e_rcd, @daniel, 'user', 'Ahh so they protect different things. Makes sense now, thanks!', NOW() - INTERVAL 6 HOUR),
  ROW(@e_meter, @aisyah, 'user', 'Congrats! 🎉', NOW() - INTERVAL 1 HOUR)
) AS v (post_id, account_id, account_type, comment, created_at)
WHERE @seed_courses;

INSERT IGNORE INTO likes (post_id, account_id, account_type)
SELECT * FROM (VALUES
  ROW(@w_welcome, @hafiz, 'user'), ROW(@w_welcome, @arjun, 'user'), ROW(@w_welcome, @nurul, 'user'),
  ROW(@w_mig, @nurul, 'user'), ROW(@w_tjoint, @hafiz, 'user'), ROW(@w_tjoint, @nurul, 'user'), ROW(@w_tjoint, @admin, 'admin'),
  ROW(@w_tig, @arjun, 'user'), ROW(@w_tig, @hafiz, 'user'),
  ROW(@e_codes, @daniel, 'user'), ROW(@e_codes, @meiling, 'user'), ROW(@e_codes, @aisyah, 'user'),
  ROW(@e_rcd, @meiling, 'user'), ROW(@e_meter, @daniel, 'user'), ROW(@e_meter, @aisyah, 'user'), ROW(@e_meter, @admin, 'admin')
) AS v (post_id, account_id, account_type)
WHERE @seed_courses;

-- ------------------------------------------- Photos for the Instagram-style feed
-- Sample photos live in uploads/posts/seed/ (placeholder images from picsum.photos).
SET @seed_media = (SELECT COUNT(*) = 0 FROM post_media);

INSERT INTO posts (course_id, poster_id, poster_type, content, created_at)
SELECT * FROM (VALUES
  ROW(@computer, @daniel, 'user', 'Our lab setup for today''s PHP workshop 💻✨ Tap a photo to see everyone''s stations', NOW() - INTERVAL 50 MINUTE),
  ROW(@welding, @hafiz, 'user', 'Workshop day 🔥 Finally getting the hang of it', NOW() - INTERVAL 30 MINUTE)
) AS v (course_id, poster_id, poster_type, content, created_at)
WHERE @seed_media;

SET @p_lab = (SELECT id FROM posts WHERE content LIKE 'Our lab setup for today%' LIMIT 1);
SET @p_workshop = (SELECT id FROM posts WHERE content LIKE 'Workshop day 🔥%' LIMIT 1);

INSERT INTO post_media (post_id, path, type, width, height, sort_order)
SELECT * FROM (VALUES
  ROW(@p_summary, 'uploads/posts/seed/notes1.jpg', 'image', 1080, 1350, 0),
  ROW(@p_summary, 'uploads/posts/seed/notes2.jpg', 'image', 1080, 1350, 1),
  ROW(@p_summary, 'uploads/posts/seed/notes3.jpg', 'image', 1080, 1350, 2),
  ROW(@p_lab, 'uploads/posts/seed/lab1.jpg', 'image', 1080, 720, 0),
  ROW(@p_lab, 'uploads/posts/seed/lab2.jpg', 'image', 1080, 720, 1),
  ROW(@p_lab, 'uploads/posts/seed/lab3.jpg', 'image', 1080, 720, 2),
  ROW(@p_lab, 'uploads/posts/seed/lab4.jpg', 'image', 1080, 720, 3),
  ROW(@w_tjoint, 'uploads/posts/seed/weld1.jpg', 'image', 1080, 1080, 0),
  ROW(@w_tjoint, 'uploads/posts/seed/weld2.jpg', 'image', 1080, 1080, 1),
  ROW(@p_workshop, 'uploads/posts/seed/workshop.jpg', 'image', 1080, 1350, 0),
  ROW(@e_meter, 'uploads/posts/seed/meter.jpg', 'image', 1080, 720, 0)
) AS v (post_id, path, type, width, height, sort_order)
WHERE @seed_media;

INSERT IGNORE INTO likes (post_id, account_id, account_type)
SELECT * FROM (VALUES
  ROW(@p_lab, @aisyah, 'user'), ROW(@p_lab, @meiling, 'user'), ROW(@p_lab, @arjun, 'user'), ROW(@p_lab, @admin, 'admin'),
  ROW(@p_workshop, @arjun, 'user'), ROW(@p_workshop, @nurul, 'user')
) AS v (post_id, account_id, account_type)
WHERE @seed_media;

INSERT INTO comments (post_id, account_id, account_type, comment, created_at)
SELECT * FROM (VALUES
  ROW(@p_lab, @meiling, 'user', 'The new monitors look so good 😍', NOW() - INTERVAL 40 MINUTE),
  ROW(@p_workshop, @arjun, 'user', 'Looking like a pro already 💪', NOW() - INTERVAL 20 MINUTE)
) AS v (post_id, account_id, account_type, comment, created_at)
WHERE @seed_media;

-- ------------------------------------------------------- Aisyah's study notes
INSERT INTO notes (owner_id, owner_type, title, body, color)
SELECT * FROM (VALUES
  ROW(@aisyah, 'user', 'Normalization cheat sheet', '1NF: atomic values\n2NF: no partial dependency\n3NF: no transitive dependency', 'brand'),
  ROW(@aisyah, 'user', 'Project ideas', 'Smart attendance (RFID + ESP32)\nInventory system with PHP', 'accent'),
  ROW(@aisyah, 'user', 'Welding safety', 'Helmet, gloves, apron. Check ventilation before starting.', 'emerald'),
  ROW(@aisyah, 'user', 'Lab schedule', 'Mon & Wed 2pm, Lab 3. Friday closed for maintenance.', 'sky'),
  ROW(@aisyah, 'user', 'Midterm checklist', 'Chapters 1-4, ERD practice, SQL JOINs, bring calculator', 'rose')
) AS v (owner_id, owner_type, title, body, color)
WHERE NOT EXISTS (SELECT 1 FROM notes WHERE owner_type = 'user' AND owner_id = @aisyah);
