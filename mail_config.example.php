<?php
// SMTP settings used to send OTP emails.
//
// Gmail setup (free):
//   1. Turn on 2-Step Verification: https://myaccount.google.com/security
//   2. Create an App Password:      https://myaccount.google.com/apppasswords
//   3. Put your Gmail address in 'username' and 'from_email', and the
//      16-character App Password (no spaces) in 'password'.
//
// While 'username' is empty the app runs in DEV MODE: no email is sent and
// every OTP is written to storage/mail.log instead.
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,              // 587 = STARTTLS, 465 = SMTPS
    'username' => '',
    'password' => '',
    'from_email' => '',
    'from_name' => 'E-Belajar',
];
