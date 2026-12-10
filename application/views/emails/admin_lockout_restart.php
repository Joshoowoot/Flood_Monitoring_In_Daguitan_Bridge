<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light">
	<title>Restart administrator sign-in wait</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f1ef;font-family:Arial,Helvetica,sans-serif;color:#34282b;">
	<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width:100%;background-color:#f5f1ef;">
		<tr>
			<td align="center" style="padding:32px 16px;">
				<table role="presentation" width="600" border="0" cellspacing="0" cellpadding="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #eadfe0;border-radius:12px;overflow:hidden;">
					<tr>
						<td style="padding:24px 32px;background-color:#741023;border-bottom:4px solid #e7b648;">
							<p style="margin:0;color:#f1d17f;font-size:12px;font-weight:bold;letter-spacing:1.6px;line-height:18px;">MDRRMO DULAG</p>
							<p style="margin:5px 0 0;color:#ffffff;font-size:20px;font-weight:bold;line-height:27px;">Daguitan Flood Monitor</p>
						</td>
					</tr>
					<tr>
						<td style="padding:32px;">
							<p style="margin:0 0 8px;color:#8a2637;font-size:12px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;line-height:18px;">Administrator account security</p>
							<h1 style="margin:0 0 12px;color:#34282b;font-size:25px;line-height:32px;">Confirm sign-in wait restart</h1>
							<p style="margin:0;color:#62575a;font-size:15px;line-height:24px;">A request was made to restart the administrator sign-in wait. Confirming this request starts a new 15-minute wait; it does not unlock sign-in immediately.</p>
							<table role="presentation" border="0" cellspacing="0" cellpadding="0" style="margin:26px auto 20px;">
								<tr>
									<td align="center" bgcolor="#8f1028" style="border-radius:8px;">
										<a href="<?php echo html_escape((string) $confirmation_url); ?>" style="display:inline-block;padding:14px 22px;border:1px solid #8f1028;border-radius:8px;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">Review and confirm</a>
									</td>
								</tr>
							</table>
							<p style="margin:0 0 18px;color:#62575a;font-size:13px;line-height:21px;">The link expires in 10 minutes and can be used once. If the button does not work, copy this address into your browser:</p>
							<p style="margin:0 0 22px;word-break:break-all;color:#8f1028;font-size:12px;line-height:19px;"><?php echo html_escape((string) $confirmation_url); ?></p>
							<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width:100%;background-color:#fff8e9;border-left:4px solid #e7b648;">
								<tr>
									<td style="padding:13px 15px;color:#5a4730;font-size:13px;line-height:20px;">If you did not request this, ignore this email. Your sign-in wait will not be changed unless the link is confirmed.</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td style="padding:18px 32px;background-color:#faf7f6;border-top:1px solid #eee6e4;">
							<p style="margin:0;color:#716266;font-size:12px;line-height:19px;">Daguitan Flood Monitoring and Early Warning System<br>This is an automated security email; please do not reply.</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
