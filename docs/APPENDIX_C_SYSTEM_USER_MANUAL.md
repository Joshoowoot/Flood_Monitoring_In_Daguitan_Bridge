# APPENDIX C

## SYSTEM USER MANUAL GUIDE

**Daguitan Bridge Flood Monitoring System**

This guide explains how the public, residents, and authorized MDRRMO personnel used the system in Dulag, Leyte. At Daguitan Bridge, an ultrasonic sensor measured the distance to the water surface. The system converted this distance into a water level and used configured thresholds to determine the warning category.

### Table of Contents

1. C.1 Public Landing Page
2. C.2 MDRRMO Administrator Dashboard
3. C.3 Resident Portal
4. C.4 Progressive Web App Installation
5. C.5 Flood Warning Levels
6. C.6 Push Notifications
7. C.7 Reports and Downloads
8. C.8 Account Management

## C.1 Public Landing Page

1. Open the official website in a browser. No account is required to view the public page.
2. On **Home**, find the monitoring panel. Read the **water level in centimeters (cm)**, the warning label, the station status, and the last update time.

**Expected result** · The page shows the latest available station information. **Announcements**, **About**, weather information, and language options are also available.

[INSERT SCREENSHOT OF THE LANDING PAGE MONITORING PANEL HERE]

*Figure C.1. Public monitoring panel showing the water level and station status.*

## C.2 MDRRMO Administrator Dashboard

1. Sign in using an authorized administrator account. Enter the verification code if prompted.
2. Open **Live Monitoring** to check the latest reading and warning level. Open **Sensor Status** to check when the station last reported. If it is **Offline**, an earlier reading may still appear. **Waiting** indicates that no reading has been received, while **Invalid measurement** indicates that the latest packet cannot be used to classify the water level.
3. Open **Flood Alerts** to review warning events and select **Acknowledge** after reviewing an event.

**Expected result** · Administrators can identify the latest station condition and record that an alert was reviewed. **Monitoring History**, **Analytics**, advisory publishing, and community report management are also available.

[INSERT SCREENSHOT OF LIVE MONITORING SHOWING WATER LEVEL, TIME, WARNING, AND STATION STATUS HERE]

*Figure C.2. Administrator interface for checking sensor readings and warning status.*

## C.3 Resident Portal

1. Select **Sign in** and enter the registered username or mobile number and password.
2. On **Dashboard**, review the measured water level, its update time, and available advisories.

**Expected result** · Residents can view station updates and relevant notices. The portal also provides **Evacuation Centers**, **Go Bag**, and **Flood / Hazard Reports**. Community reports are for review. Contact local responders directly in an emergency.

[INSERT SCREENSHOT OF THE RESIDENT DASHBOARD WITH THE WARNING AND ADVISORY AREAS HERE]

*Figure C.3. Resident dashboard showing station information and advisories.*

## C.4 Progressive Web App Installation

1. Open the HTTPS website in a supported browser. Select **Install App** if offered. On Android or desktop Chrome, the browser menu may also offer installation. On iPhone Safari, use **Share → Add to Home Screen**.
2. Open the installed icon. To remove it later, use the device or browser’s removal control.

**Expected result** · The system can open from the installed icon. The **Go Bag** page also links to a cacheable emergency guide. Live readings require a connection. [Google Chrome Help](https://support.google.com/chrome/answer/9658361) · [Apple iPhone User Guide](https://support.apple.com/en-lamr/guide/iphone/iphea86e5236/ios)

[INSERT SCREENSHOT OF THE INSTALL APP PROMPT HERE]

*Figure C.4. Browser installation prompt for the monitoring application.*

## C.5 Flood Warning Levels

Check the reading time and station status before interpreting a warning. The ranges below reflect the reviewed project settings.

| Status | Measured water level | Action |
| --- | --- | --- |
| **Normal** | At or below **13.44 cm** | Check official updates as local conditions warrant. |
| **Green** | Above **13.44 cm** through **24.12 cm** | Monitor advisories and prepare essential supplies. |
| **Yellow** | Above **24.12 cm** through **35.26 cm** | Check official instructions for pre-emptive evacuation. |
| **Red** | Above **35.26 cm** | Follow evacuation instructions from authorized local officials. |

**Expected result** · A valid reading receives the highest warning level whose threshold it exceeds. A reading of exactly **35.26 cm** remains Yellow. Weather provides context. The estimated time to the next threshold assumes the recent rise rate continues and is separate from the measured level. [PAGASA flood safety guidance](https://bagong.pagasa.dost.gov.ph/learning-tools/floods)

[INSERT SCREENSHOT OF THE SYSTEM WARNING LEVELS PANEL HERE]

*Figure C.5. Project warning categories for measured water levels.*

## C.6 Push Notifications

1. While signed in, open the notification bell and choose **Enable Push Notifications**, or use the **Enable notifications** prompt.
2. Allow notifications in the browser and wait for confirmation. Use the bell to read notices or **Turn off on this device** to stop push on that device.

**Expected result** · Eligible alerts and advisories can appear on the subscribed device. Delivery depends on device permissions and connectivity. **SMS Broadcast** is a separate administrator feature.

[INSERT SCREENSHOT OF THE NOTIFICATION BELL WITH THE ENABLE CONTROL HERE]

*Figure C.6. Resident control for enabling browser push notifications.*

## C.7 Reports and Downloads

1. As an administrator, open **Monitoring History**, apply the available filters, and select **Export**. Use **Reports** for the operations snapshot or the complete alert history.
2. Download the file and check its period, contents, and measurement units.

**Expected result** · The selected records are available as CSV or PDF where offered. A monitoring history chart can also be saved as PNG when available. Analytics and Community Reports have separate export controls.

[INSERT SCREENSHOT OF MONITORING HISTORY WITH THE EXPORT MENU OPEN HERE]

*Figure C.7. Export options for stored water-level records and the history chart.*

## C.8 Account Management

1. New residents can select **Sign up**, complete the form, and enter the six-digit email verification code.
2. Open **My Profile** to edit contact details or change a password. Use **Forgot password?** for email-based sign-in recovery. Changing the password in the profile still requires the current password.
3. Select **Sign out** in the Resident Portal or **Logout** in the administrator portal when finished.

**Expected result** · Residents can verify access and maintain their profile. Signing out closes the account session. Keep passwords and verification codes private.

[INSERT SCREENSHOT OF MY PROFILE SHOWING EDITABLE CONTACT DETAILS WITH DEMONSTRATION DATA HERE]

*Figure C.8. Resident profile controls for maintaining account information.*
