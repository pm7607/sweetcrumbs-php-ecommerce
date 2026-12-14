<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer/Exception.php';
require_once 'PHPMailer/PHPMailer.php';
require_once 'PHPMailer/SMTP.php';
require_once 'dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

require_once __DIR__ . '/mail_config.php';

function sendOrderEmail($to_email, $to_name, $subject, $body, $pdf_attachment = null) {
    // Email is optional: skip quietly when SMTP is not configured (see mail_config.php)
    if (!SMTP_ENABLED || empty($to_email)) {
        return false;
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom($mail->Username, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        if ($pdf_attachment !== null) {
            $mail->addStringAttachment($pdf_attachment, 'SweetCrumbs_Invoice.pdf', 'base64', 'application/pdf');
        }
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function generateInvoicePDF($order_id, $customer_name, $total, $payment, $date, $address, $items = [], $message = '', $weight = '', $discount_amount = 0, $coupon_code = '', $addons_charge = 0, $addons_list = '') {
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true); // allow remote images like icons
    $dompdf = new Dompdf($options);

    $items_html = '';
    $subtotal_sum = 0;
    $has_gd = extension_loaded('gd');

    foreach ($items as $item) {
        $raw_img = $item['image'] ?? $item['img'] ?? '';
        $img_src = '';
        
        if ($has_gd && !empty($raw_img)) {
            $paths_to_try = [
                __DIR__ . '/Admin/uploads/' . $raw_img,
                __DIR__ . '/admin/uploads/' . $raw_img,
                __DIR__ . '/uploads/' . $raw_img,
                __DIR__ . '/image/' . $raw_img,
                __DIR__ . '/' . $raw_img
            ];
            
            $img_path = '';
            foreach ($paths_to_try as $p) {
                if (file_exists($p) && !is_dir($p)) {
                    $img_path = $p;
                    break;
                }
            }
            
            if ($img_path) {
                $img_data = @file_get_contents($img_path);
                if ($img_data) {
                    $mime = function_exists('mime_content_type') ? (@mime_content_type($img_path) ?: 'image/jpeg') : 'image/jpeg';
                    $img_src = 'data:' . $mime . ';base64,' . base64_encode($img_data);
                }
            } elseif (filter_var($raw_img, FILTER_VALIDATE_URL)) {
                $img_data = @file_get_contents($raw_img);
                if ($img_data) {
                    $img_src = 'data:image/jpeg;base64,' . base64_encode($img_data);
                }
            }
        }
        
        $price = number_format($item['price'], 2);
        $total_price = number_format($item['price'] * $item['qty'], 2);
        $subtotal_sum += ($item['price'] * $item['qty']);
        
        $img_td = '';
        if ($has_gd && !empty($img_src)) {
            $img_td = "<td style='width: 70px;'>
                        <img src='{$img_src}' style='width: 60px; height: 60px; border-radius: 12px; object-fit: cover;'>
                    </td>";
        }

        $items_html .= "
        <div style='margin-bottom: 20px;'>
            <table style='width: 100%;'>
                <tr>
                    {$img_td}
                    <td style='vertical-align: middle;'>
                        <div style='font-size: 16px; font-weight: bold; color: #333;'>{$item['name']}</div>
                        <div style='font-size: 14px; color: #777; margin-top: 4px;'>Qty: {$item['qty']} &nbsp;|&nbsp; Unit: Rs. {$price}</div>
                    </td>
                    <td style='text-align: right; vertical-align: middle;'>
                        <div style='font-size: 16px; font-weight: bold; color: #e91e63;'>Rs. {$total_price}</div>
                    </td>
                </tr>
            </table>
        </div>";
    }

    $msg_badge = '';
    if (!empty($message)) {
        $icon_html = ($has_gd && extension_loaded('gd')) ? "<img src='https://cdn-icons-png.flaticon.com/16/1380/1380338.png' style='vertical-align: middle; margin-right: 5px;'>" : "";
        $msg_badge = "<div style='display: inline-block; background: #fff0f5; color: #e91e63; padding: 8px 15px; border-radius: 30px; font-size: 12px; font-weight: bold; margin-right: 10px;'>{$icon_html} \"{$message}\"</div>";
    }
    
    $wt_badge = '';
    if (!empty($weight)) {
        $icon_html = ($has_gd && extension_loaded('gd')) ? "<img src='https://cdn-icons-png.flaticon.com/16/679/679720.png' style='vertical-align: middle; margin-right: 5px;'>" : "";
        $wt_badge = "<div style='display: inline-block; background: #fff0f5; color: #e91e63; padding: 8px 15px; border-radius: 30px; font-size: 12px; font-weight: bold;'>{$icon_html} {$weight}</div>";
    }

    $formatted_total = number_format($total, 2);

    $html = "
    <html>
    <head>
        <style>
            body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background: #ffffff; margin: 0; padding: 0; color: #333; }
            .invoice-box { background: #ffffff; border-radius: 20px; overflow: hidden; margin: 0 auto; border: 1px solid #f0f0f0; }
            .header { background: #e91e63; padding: 40px; color: #ffffff; }
            .header table { width: 100%; color: #ffffff; }
            .header h1 { margin: 0; font-size: 28px; letter-spacing: 1px; }
            .header p { margin: 5px 0 0 0; font-size: 12px; letter-spacing: 2px; color: #ffb6c1; text-transform: uppercase; }
            .success-bar { background: #e8f5e9; padding: 15px 40px; color: #2e7d32; font-weight: bold; font-size: 14px; }
            .content { padding: 40px; }
            .info-table { width: 100%; border-collapse: separate; border-spacing: 20px 0; margin-left: -20px; margin-right: -20px; margin-bottom: 30px; }
            .info-box { background: #fff5f8; padding: 25px; border-radius: 15px; width: 50%; vertical-align: top; }
            .info-title { color: #e91e63; font-weight: bold; font-size: 14px; margin-bottom: 15px; }
            .info-row { margin-bottom: 10px; font-size: 13px; }
            .info-label { color: #888; display: inline-block; width: 80px; }
            .info-value { font-weight: bold; color: #333; }
            .items-title { font-size: 18px; font-weight: bold; color: #555; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
            .total-box { background: #fafafa; border-radius: 15px; padding: 25px; margin-top: 30px; border: 1px solid #f5f5f5; }
            .total-row { margin-bottom: 15px; font-size: 14px; }
            .total-label { color: #888; }
            .total-value { float: right; font-weight: bold; color: #333; }
            .total-final { font-size: 20px; font-weight: bold; border-top: 1px solid #eee; padding-top: 15px; margin-top: 15px; }
            .footer { background: #fff8f3; padding: 30px; text-align: center; border-top: 1px solid #ffeeee; }
            .footer h3 { color: #e91e63; margin: 0 0 10px 0; font-size: 16px; }
            .footer p { color: #999; font-size: 12px; margin: 5px 0; }
        </style>
    </head>
    <body>
        <div class='invoice-box'>
            <div class='header'>
                <table>
                    <tr>
                        <td style='vertical-align: middle;'>
                            <h1>Sweet Crumbs</h1>
                            <p>TAX INVOICE</p>
                        </td>
                        <td style='text-align: right; vertical-align: middle;'>
                            <div style='font-size: 14px; font-weight: bold;'>Invoice #SC-000{$order_id}</div>
                            <div style='font-size: 12px; color: #ffb6c1; margin-top: 5px;'>{$date}</div>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class='success-bar'>
                Order Placed Successfully &mdash; {$payment}
            </div>

            <div class='content'>
                <table class='info-table'>
                    <tr>
                        <td class='info-box'>
                            <div class='info-title'>Customer Details</div>
                            <div class='info-row'><span class='info-label'>Name</span><span class='info-value'>{$customer_name}</span></div>
                            <div class='info-row'><span class='info-label'>Order ID</span><span class='info-value'>#{$order_id}</span></div>
                            <div class='info-row'><span class='info-label'>Status</span><span class='info-value' style='color: #e91e63;'>Pending</span></div>
                        </td>
                        <td class='info-box'>
                            <div class='info-title'>Delivery Info</div>
                            <div class='info-row'><span class='info-label'>Date</span><span class='info-value'>{$date}</span></div>
                            <div class='info-row'><span class='info-label'>Address</span><span class='info-value'>{$address}</span></div>
                            <div class='info-row'><span class='info-label'>Payment</span><span class='info-value'>{$payment}</span></div>
                        </td>
                    </tr>
                </table>

                <div style='margin-bottom: 30px;'>
                    {$msg_badge}
                    {$wt_badge}
                </div>

                <div class='items-title'>
                    Items Ordered
                </div>

                {$items_html}

                <div class='total-box'>
                    <div class='total-row'>
                        <span class='total-label'>Subtotal</span>
                        <span class='total-value'>Rs. " . number_format($subtotal_sum, 2) . "</span>
                    </div>
                    " . ($addons_charge > 0 ? "
                    <div class='total-row'>
                        <span class='total-label'>Add-ons (" . htmlspecialchars($addons_list) . ")</span>
                        <span class='total-value'>+ Rs. " . number_format($addons_charge, 2) . "</span>
                    </div>" : "") . "
                    " . ($discount_amount > 0 ? "
                    <div class='total-row'>
                        <span class='total-label' style='color: #2e7d32;'>Discount (" . htmlspecialchars($coupon_code ?: 'Offer') . ")</span>
                        <span class='total-value' style='color: #2e7d32;'>- Rs. " . number_format($discount_amount, 2) . "</span>
                    </div>" : "") . "
                    <div class='total-row'>
                        <span class='total-label'>Delivery</span>
                        <span class='total-value' style='color: #2e7d32;'>FREE</span>
                    </div>
                    <div class='total-final'>
                        <span class='total-label' style='color: #333;'>Total Payable</span>
                        <span class='total-value' style='color: #e91e63; font-size: 24px;'>Rs. {$formatted_total}</span>
                    </div>
                </div>
            </div>

            <div class='footer'>
                <h3>Thank you for ordering from Sweet Crumbs!</h3>
                <p>123 Demo Street, Rajkot, Gujarat &nbsp;|&nbsp; +91 90000 00000 &nbsp;|&nbsp; info@sweetcrumbs.example</p>
                <p>This is a computer-generated invoice. No signature required.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    try {
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    } catch (\Throwable $e) {
        // Fallback: strip all <img> tags and render clean PDF without images if GD extension is missing or fails
        $clean_html = preg_replace('/<img[^>]*>/i', '', $html);
        $dompdf_clean = new Dompdf();
        $dompdf_clean->loadHtml($clean_html);
        $dompdf_clean->setPaper('A4', 'portrait');
        $dompdf_clean->render();
        return $dompdf_clean->output();
    }
}
?>
