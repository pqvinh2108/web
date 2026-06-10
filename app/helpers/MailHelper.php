<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'vendor/autoload.php';

class MailHelper {
    public static function sendResetPasswordEmail($toEmail, $resetToken) {
        $mail = new PHPMailer(true);

        try {
            // Cấu hình Server SMTP
            $mail->isSMTP();                                            // Gửi mail bằng SMTP
            $mail->Host       = 'smtp.gmail.com';                       // Server SMTP của Google
            $mail->SMTPAuth   = true;                                   // Bật xác thực SMTP
            
            // --- THAY ĐỔI THÔNG TIN CỦA BẠN VÀO ĐÂY ---
            $mail->Username   = 'p.q.vinh2108@gmail.com';         // Email Gmail của bạn
            $mail->Password   = 'gqba dhvp mzwp upir';                    // Mật khẩu Ứng Dụng (App Password)
            // ------------------------------------------

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            // Mã hóa SSL
            $mail->Port       = 465;                                    // Cổng SSL

            $mail->CharSet    = 'UTF-8';

            // Cấu hình Người gửi và Người nhận
            $mail->setFrom($mail->Username, 'PhoneStore Admin');
            $mail->addAddress($toEmail);                                // Email người nhận

            // Nội dung Email
            $mail->isHTML(true);                                        // Set email format to HTML
            $mail->Subject = 'PhoneStore - Yêu cầu Đặt lại mật khẩu';
            
            $resetLink = "http://localhost:8080/webbanhang-main/index.php?url=reset-password&token=" . $resetToken;
            
            $mail->Body    = "
                <h3>Chào bạn,</h3>
                <p>Bạn (hoặc ai đó) vừa yêu cầu đặt lại mật khẩu cho tài khoản tại PhoneStore.</p>
                <p>Vui lòng click vào đường link dưới đây để đổi mật khẩu mới:</p>
                <p><a href='{$resetLink}'>{$resetLink}</a></p>
                <br>
                <p>Mã đặt lại mật khẩu của bạn là (nếu không bấm được link): <b>{$resetToken}</b></p>
                <p>Link này sẽ hết hạn trong vòng 30 phút.</p>
                <p>Nếu bạn không yêu cầu, vui lòng bỏ qua email này.</p>
            ";
            
            $mail->AltBody = "Link đặt lại mật khẩu của bạn là: {$resetLink}. Mã Token: {$resetToken}";

            $mail->send();
            return true;
        } catch (Exception $e) {
            // Trả về chi tiết lỗi để dễ debug
            throw new Exception("Mailer Error: " . $mail->ErrorInfo);
        }
    }
}
?>
