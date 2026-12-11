<!DOCTYPE html>
<html>
<head>
    <title>Password Reset</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f4f4f4;">

    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 20px; border-radius: 8px; text-align: center;">
        
        <h2 style="color: #333;">Password Reset Request</h2>
        
        <p style="color: #555; font-size: 16px;">
            You requested to reset your password for the app. 
            Use the code below to complete the process.
        </p>

        <div style="margin: 30px 0;">
            <span style="display: inline-block; padding: 15px 30px; font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #fff; background-color: #007bff; border-radius: 5px;">
                {{ $otp }}
            </span>
        </div>

        <p style="color: #999; font-size: 14px;">
            This code will expire in 15 minutes. <br>
            If you did not request this change, please ignore this email.
        </p>
        
    </div>

</body>
</html>