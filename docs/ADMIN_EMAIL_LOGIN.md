# Administrator email sign-in

Admin sign-in requires the account password and, for an untrusted browser, a
one-time code sent to `mdrrmodulag2026@gmail.com`. Codes expire after five
minutes and allow up to five attempts. A browser is remembered for 89 days after
the code is verified. Three consecutive incorrect password attempts within the
login-throttle window revoke remembered browsers; the code is required again
after the correct password is entered. The password is still required on every
sign-in.

Email delivery uses Gmail SMTP. Enable 2-Step Verification on the sending Gmail
account, create a Google App Password, and configure these environment variables
for the Apache process:

```text
DAGUITAN_SMTP_USER=mdrrmodulag2026@gmail.com
DAGUITAN_SMTP_APP_PASSWORD=<Google App Password>
```

The app password is not the account's normal Gmail password. Do not commit it or
share it in chat. Restart Apache after setting the variables. The SMTP host and
port default to `smtp.gmail.com` and `587`; set `DAGUITAN_SMTP_HOST` or
`DAGUITAN_SMTP_PORT` only if using a different SMTP service.

Alternatively, add `smtp_user` and `smtp_app_password` to the array returned by
`application/config/secrets.php`. Keep that file private and preserve any
existing keys in it.
