<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light">
	<title><?php echo html_escape((string) $heading); ?></title>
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
							<p style="margin:0 0 8px;color:#8a2637;font-size:12px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;line-height:18px;"><?php echo html_escape((string) $eyebrow); ?></p>
							<h1 style="margin:0 0 12px;color:#34282b;font-size:25px;line-height:32px;"><?php echo html_escape((string) $heading); ?></h1>
							<p style="margin:0;color:#62575a;font-size:15px;line-height:24px;"><?php echo html_escape((string) $intro); ?></p>
							<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width:100%;margin:24px 0 18px;background-color:#fff8f4;border:1px solid #f0dfd8;border-radius:10px;">
								<tr>
									<td align="center" style="padding:22px 12px;">
										<p style="margin:0 0 8px;color:#716266;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;line-height:18px;">Your verification code</p>
										<p dir="ltr" style="margin:0;color:#741023;font-family:'Courier New',Courier,monospace;font-size:34px;font-weight:bold;letter-spacing:8px;line-height:44px;"><?php echo html_escape((string) $code); ?></p>
									</td>
								</tr>
							</table>
							<p style="margin:0 0 18px;color:#62575a;font-size:14px;line-height:22px;"><strong style="color:#34282b;"><?php echo html_escape((string) $expiry_notice); ?></strong> <?php echo html_escape((string) $expiry_detail); ?></p>
							<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width:100%;background-color:#fff8e9;border-left:4px solid #e7b648;">
								<tr>
									<td style="padding:13px 15px;color:#5a4730;font-size:13px;line-height:20px;">
										<strong>Keep your account safe.</strong> Never share this code. MDRRMO staff will never ask you to send it to them.
									</td>
								</tr>
							</table>
							<p style="margin:22px 0 0;color:#716266;font-size:13px;line-height:21px;"><?php echo html_escape((string) $closing_note); ?></p>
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
