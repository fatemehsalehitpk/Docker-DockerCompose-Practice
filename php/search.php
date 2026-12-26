<?php
session_start();

if (empty($_SESSION['ok'])) {
    header("Location: index.php");
    exit;
}

$err = '';
$data = null;
$query = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $query = trim($_POST['query'] ?? '');

    if ($query === '') {
        $err = "عبارت جست‌وجو را وارد کنید.";
    } elseif (!isset($_FILES['myfile']) || $_FILES['myfile']['error'] !== UPLOAD_ERR_OK) {
        $err = "فایلی انتخاب نشده یا آپلود با خطا مواجه شد.";
    } else {
        $name = $_FILES['myfile']['name'];
        $size = $_FILES['myfile']['size'];
        $tmp = $_FILES['myfile']['tmp_name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($ext !== 'txt') {
            $err = "فقط فایل txt مجاز است.";
        } elseif ($size <= 0 || $size > 10240) {
            $err = "حجم فایل باید حداکثر ۱۰ کیلوبایت باشد.";
        } else {
            $text = file_get_contents($tmp);

            if (!mb_check_encoding($text, 'UTF-8')) {
                $err = "کدگذاری فایل باید UTF-8 باشد.";
            } else {
                $api_url = getenv('API_URL') ?: 'http://api:5000/search';
                $json_data = json_encode([
                    'text' => $text,
                    'query' => $query
                ], JSON_UNESCAPED_UNICODE);

                $ch = curl_init($api_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 20);

                $res = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curl_error = curl_error($ch);
                curl_close($ch);

                if ($curl_error) {
                    $err = "عدم ارتباط با سرویس پایتون: " . $curl_error;
                } else {
                    $decoded = json_decode($res, true);
                    if ($code !== 200) {
                        $err = $decoded['error'] ?? "خطا در پردازش درخواست.";
                    } else {
                        $data = $decoded;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>جست‌وجو در فایل</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f2f2f2; padding: 40px; }
        .box { max-width: 580px; margin: auto; background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 6px; }
        h3 { margin-top: 0; }
        .row { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; font-size: 13px; }
        input[type="text"], input[type="file"] { width: 100%; padding: 7px; border: 1px solid #bbb; border-radius: 4px; box-sizing: border-box; font-family: Tahoma; }
        button { width: 100%; padding: 9px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .err { background: #ffe6e6; border: 1px solid #ff9999; color: #b30000; padding: 8px; margin-top: 12px; font-size: 13px; border-radius: 4px; }
        .res { background: #f9f9f9; border: 1px solid #ddd; padding: 12px; margin-top: 15px; border-radius: 4px; }
        .regex { direction: ltr; text-align: left; background: #222; color: #eee; padding: 8px; font-family: monospace; margin: 6px 0; border-radius: 4px; overflow-x: auto; }
        .items { direction: ltr; text-align: left; background: #fff; border: 1px solid #ddd; padding: 8px; max-height: 200px; overflow-y: auto; font-family: monospace; }
    </style>
</head>
<body>

<div class="box">
    <h3>مرحله دوم: جست‌وجوی هوشمند</h3>

    <form method="POST" enctype="multipart/form-data">
        <div class="row">
            <label>فایل متنی (txt - حداکثر 10KB):</label>
            <input type="file" name="myfile" accept=".txt">
        </div>

        <div class="row">
            <label>درخواست جست‌وجو:</label>
            <input type="text" name="query" value="<?= htmlspecialchars($query) ?>" placeholder="تمام آدرس‌های IPv4 را پیدا کن">
        </div>

        <button type="submit">جست‌وجو</button>
    </form>

    <?php if ($err !== ''): ?>
        <div class="err"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if ($data !== null): ?>
        <div class="res">
            <div><strong>عبارت منظم (Regex):</strong></div>
            <div class="regex"><?= htmlspecialchars($data['regex']) ?></div>

            <p><strong>تعداد تطابق‌ها:</strong> <?= $data['count'] ?></p>

            <?php if ($data['count'] > 0): ?>
                <div class="items">
                    <ul>
                        <?php foreach ($data['matches'] as $m): ?>
                            <li><?= htmlspecialchars($m) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div>موردی یافت نشد.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p style="font-size: 12px; margin-top: 15px;"><a href="index.php">بازگشت</a></p>
</div>

</body>
</html>
