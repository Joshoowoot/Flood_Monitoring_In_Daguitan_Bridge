# Web Push notifications

The Resident Portal uses the Web Push API and the root-scope service worker (`sw.js`) to deliver browser notifications. Residents do not need to keep the portal open, but delivery while it is closed depends on the browser, device, network, and operating-system background settings.

## Requirements and deployment

- Serve the site over HTTPS. `localhost` is allowed for development; a plain HTTP deployment on a network host is not.
- Keep the public and private VAPID keys configured on the server using the existing ignored `application/config/web_push_keys.php` file or the supported environment variables. Set the VAPID subject to a real `mailto:` contact. Never commit or expose the private key.
- Use the same VAPID key pair across deployments that share subscriptions. Changing the key pair invalidates existing browser subscriptions; residents must enable notifications again.
- Subscription endpoints are tied to the site's origin. If an ngrok URL changes, residents must open the new HTTPS URL and register again. Use a stable ngrok hostname where possible.
- The database setup creates the `push_subscriptions` table. Ensure the application database user can create/update it and that outbound HTTPS requests to browser push services are allowed.
- The Composer `minishlink/web-push` dependency must be installed. Keep PHP's OpenSSL extension enabled.

## Resident setup

1. Open the Resident Portal in a supported browser over HTTPS and sign in. A floating opt-in prompt appears automatically if this device is not subscribed.
2. Tap **Enable notifications** and allow the browser permission prompt. Browsers require this user action; a site cannot safely trigger the native permission dialog on page load.
3. Keep the site open until the control reports that notifications are enabled.

You can dismiss the floating prompt for the current tab session and enable push later from the notification bell. If permission was blocked, open the browser's site settings for this exact site, change Notifications to **Allow**, then use **Check again**. On Android Chrome, site notification permission and Android's app-level notification permission must both be enabled. Check battery/background restrictions if notifications arrive only while Chrome is open.

When permission is granted, the app stores the browser's push subscription against the signed-in resident. Signing out does not remove the device subscription; use the portal's notification control to disable it on that device. The service removes subscriptions rejected as expired by the push provider.

## Events and administrator test

- New water-level warning transitions generate push alerts; a return to normal generates a clearance notification. Repeated readings at the same level are de-duplicated.
- Publishing a green, yellow, or red warning sends a push automatically. For other important announcements, an administrator can select the **send push notification** option when publishing.
- Administrators can use **Send test notification** in the notification controls. It sends a test to that administrator's registered devices, reports delivery status, and is limited to one send attempt per minute after a delivery attempt. Register the administrator's device first.

The test confirms server-to-provider delivery, not that every device displayed a banner. To verify actual receipt, use the test with the target device online and its browser and operating-system notification permissions enabled. Delivery failures are reported by the endpoint and are available in the application logs; subscription endpoint values must not be copied into support messages.

## Browser and background-delivery limits

The service worker uses the Dulag seal as the notification icon. Announcement notifications use the first uploaded announcement photo as their optional large image; notifications without an announcement photo omit the large image. An event-specific action such as **View flood alert** or **Read advisory** opens the relevant Resident Portal destination. Supported browsers can show native notification UI, including Android's notification shade; some may omit optional images or action buttons. The browser and operating system control exact presentation, lock-screen visibility, sound, and timing.

Web Push cannot guarantee delivery when the device is offline, the browser is force-stopped or background-restricted, the subscription has expired, notifications are disabled, or the browser/platform does not support background push. On iOS/iPadOS, Web Push availability and behavior depend on OS version and browser installation mode; follow Apple's current Home Screen web app requirements. Residents may need to reopen the portal after changing browser or OS notification settings.
