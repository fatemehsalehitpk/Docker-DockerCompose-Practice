<?php
session_start();

$errors = [];
$id = '';
$phone = '';
$email = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (!preg_match('/^[0-9]{10}$/', $id)) {
        $errors[] = "کد ملی باید دقیقاً ۱۰ رقم عددی باشد.";
    }

    if (!preg_match('/^09[0-9]{9}$/', $phone)) {
        $errors[] = "شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "ایمیل وارد شده معتبر نیست.";
    }

    $len = mb_strlen($address, 'UTF-8');
    if ($len < 10 || $len > 200) {
        $errors[] = "نشانی باید بین ۱۰ تا ۲۰۰ کاراکتر باشد.";
    } elseif (!preg_match('/^[\x{0600}-\x{06FF}a-zA-Z0-9\s\-\.\،\,\(\)\/]+$/u', $address)) {
        $errors[] = "نشانی دارای کاراکتر غیرمجاز است.";
    }

    if (empty($errors)) {
        $_SESSION['ok'] = true;
        header("Location: search.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ثبت اطلاعات کاربر</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f2f2f2; padding: 40px; }
        .box { max-width: 420px; margin: auto; background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 6px; }
        h3 { text-align: center; margin-top: 0; }
        .row { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; font-size: 13px; }
        input, textarea { width: 100%; padding: 7px; border: 1px solid #bbb; border-radius: 4px; box-sizing: border-box; font-family: Tahoma; }
        button { width: 100%; padding: 9px; background: #0066cc; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .err { background: #ffe6e6; border: 1px solid #ff9999; color: #b30000; padding: 8px; margin-bottom: 12px; font-size: 13px; border-radius: 4px; }
    </style>
</head>
<body>

<div class="box">
    <h3>مرحله اول: اطلاعات شخصی</h3>

    <?php if (!empty($errors)): ?>
        <div class="err">
            <?php foreach ($errors as $e): ?>
                <div>- <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="row">
            <label>کد ملی:</label>
            <input type="text" name="id" value="<?= htmlspecialchars($id) ?>" placeholder="0123456789">
        </div>

        <div class="row">
            <label>شماره موبایل:</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="09123456789">
        </div>

        <div class="row">
            <label>ایمیل:</label>
            <input type="text" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="student@example.com">
        </div>

        <div class="row">
            <label>نشانی:</label>
            <textarea name="address" rows="3"><?= htmlspecialchars($address) ?></textarea>
        </div>

        <button type="submit">ادامه</button>
    </form>
</div>

</body>
</html>
