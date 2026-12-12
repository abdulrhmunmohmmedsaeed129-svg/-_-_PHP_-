<?php
$host = "localhost";
$dbname = "std_school";
$username = "root";
$password = "";


$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);



$error = "";
$oldName = "";
$oldStat = "1";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $oldName = $_POST["_name"];
    $oldStat = $_POST["_stat"];

    if ($oldName == "") {
        $error = "يرجى إدخال اسم الطالب";
    } elseif (!isset($_FILES["_imge"]) || $_FILES["_imge"]["error"] != 0) {
        $error = "يرجى اختيار صورة صحيحة";
    } elseif ($_FILES["_imge"]["size"] > 2 * 1024 * 1024) {
        $error = "حجم الصورة يجب ألا يتجاوز 2MB";
    } else {

        $tmp = $_FILES["_imge"]["tmp_name"];

       
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $ImageType = $finfo->file($tmp);

        if ($ImageType == "image/jpeg") {
            $extension = "jpg";
        } elseif ($ImageType == "image/png") {
            $extension = "png";
        } elseif ($ImageType == "image/webp") {
            $extension = "webp";
        } else {
            $extension = "";
            $error = "نوع الصورة غير مسموح";
        }

        if ($error == "" && getimagesize($tmp) == false) {
            $error = "الملف المرفوع ليس صورة صالحة";
        }

        if ($error == "") {

            if (!is_dir("uploads")) {
                mkdir("uploads", 0755, true);
            }

            $fileName = bin2hex(random_bytes(16)) . "." . $extension;
            $photo = "uploads/" . $fileName;

            if (move_uploaded_file($tmp, $photo)) {

                $insertSql = "INSERT INTO student (name, photo, stata)
                              VALUES (:name, :photo, :stata)";
                $stmt = $pdo->prepare($insertSql);
                $stmt->bindValue(":name", $oldName);
                $stmt->bindValue(":photo", $photo);
                $stmt->bindValue(":stata", $oldStat);
                $stmt->execute();

                header("Location: index.php");
                exit;

            } else {
                $error = "تعذر حفظ الصورة";
            }
        }
    }
}


$sql = "SELECT COUNT(*) AS total, SUM(stata = 1) AS active FROM student";
$stmt = $pdo->query($sql);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

$totalStudents = $row["total"];
$activeStudents = $row["active"];
$inactiveStudents = $totalStudents - $activeStudents;


$search = $_GET["q"] ?? "";

if ($search != "") {
    $sql = "SELECT id, name, photo, stata FROM student
            WHERE name LIKE :q1 OR CAST(id AS CHAR) LIKE :q2
            ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":q1" => "%" . $search . "%", ":q2" => "%" . $search . "%"]);
} else {
    $sql = "SELECT id, name, photo, stata FROM student ORDER BY id DESC";
    $stmt = $pdo->query($sql);
}

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$count = count($students);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>إدارة الطلاب</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, Tahoma, sans-serif;
}

body {
    background: #f4f6fb;
    color: #1e293b;
}

.container {
    padding: 35px;
    max-width: 1400px;
    margin: auto;
}

/* Header */

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header h1 {
    font-size: 28px;
}

.header p {
    color: #94a3b8;
    margin-top: 8px;
}

.add-btn {
    display: inline-block;
    background: #2563eb;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 9px;
    cursor: pointer;
    font-size: 15px;
    user-select: none;
}

/* Statistics */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #00000008;
}

.stat-card span {
    color: #94a3b8;
}

.stat-card h2 {
    font-size: 28px;
    margin-top: 12px;
    color: #2563eb;
}

/* Section */

.section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 15px;
}

.search-form {
    display: flex;
    gap: 8px;
    align-items: center;
}

.search-form input {
    padding: 12px;
    width: 250px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    outline: none;
}

.search-form button {
    padding: 12px 18px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}

.search-form a {
    color: #64748b;
    font-size: 13px;
    text-decoration: none;
}

/* Students */

.students {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 22px;
}

.student-card {
    background: white;
    padding: 25px 15px;
    border-radius: 15px;
    text-align: center;
    transition: 0.3s;
    border: 1px solid #edf0f5;
}

.student-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px #0000000d;
}

.student-card img,
.no-photo {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    margin-bottom: 15px;
}

.no-photo {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e0e7ff;
    color: #2563eb;
    font-size: 34px;
    font-weight: bold;
}

.student-card h3 {
    font-size: 17px;
    margin-bottom: 9px;
    word-break: break-word;
}

.student-card p {
    color: #94a3b8;
    font-size: 13px;
    margin-bottom: 15px;
}

.active, .inactive {
    display: inline-block;
    padding: 6px 18px;
    border-radius: 20px;
    font-size: 12px;
}

.active {
    background: #dcfce7;
    color: #15803d;
}

.inactive {
    background: #fee2e2;
    color: #dc2626;
}

/* Modal (بدون جافا سكربت: checkbox + label) */

.toggle {
    display: none;
}

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: #00000070;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.toggle:checked ~ .modal {
    display: flex;
}

.overlay {
    position: absolute;
    inset: 0;
    cursor: default;
}

.form-box {
    background: white;
    width: 380px;
    max-width: 90%;
    max-height: 95vh;
    overflow-y: auto;
    padding: 28px;
    border-radius: 15px;
    position: relative;
    z-index: 1;
}

.form-box h2 {
    margin-bottom: 8px;
}

.form-box p {
    color: #94a3b8;
    margin-bottom: 22px;
}

.close {
    position: absolute;
    left: 20px;
    top: 15px;
    font-size: 25px;
    color: #64748b;
    cursor: pointer;
}

.field-label {
    display: block;
    margin: 14px 0 7px;
    font-size: 14px;
}

.form-box input[type="text"],
.form-box input[type="file"],
.form-box select {
    width: 100%;
    padding: 11px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    outline: none;
}

.form-box button {
    width: 100%;
    margin-top: 22px;
    padding: 13px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}

.error-box {
    background: #fee2e2;
    color: #b91c1c;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 10px;
}

/* Empty */

.empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 50px;
    color: #94a3b8;
    background: white;
    border-radius: 12px;
}

/* Responsive */

@media (max-width: 650px) {

    .container {
        padding: 18px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .header {
        gap: 15px;
    }

    .section-title {
        flex-direction: column;
        align-items: stretch;
    }

    .search-form input {
        width: 100%;
        flex: 1;
    }

}

</style>

</head>

<body>

<!-- مفتاح فتح/إغلاق النافذة (يبقى مفتوحًا إذا حدث خطأ) -->
<input type="checkbox" id="formToggle" class="toggle" <?php echo $error !== "" ? "checked" : ""; ?>>

<div class="container">

    <!-- Header -->

    <header class="header">

        <div>

            <h1>الطلاب</h1>

            <p>إدارة ومتابعة بيانات الطلاب</p>

        </div>

        <label for="formToggle" class="add-btn">

            + إضافة طالب

        </label>

    </header>


    <!-- Statistics -->

    <div class="stats">

        <div class="stat-card">

            <span>إجمالي الطلاب</span>

            <h2><?php echo $totalStudents; ?></h2>

        </div>

        <div class="stat-card">

            <span>الطلاب النشطون</span>

            <h2><?php echo $activeStudents; ?></h2>

        </div>

        <div class="stat-card">

            <span>غير النشطين</span>

            <h2><?php echo $inactiveStudents; ?></h2>

        </div>

    </div>


    <!-- Student List -->

    <div class="section-title">

        <h2>قائمة الطلاب</h2>

        <form class="search-form" method="get" action="">

            <input type="text"
                   name="q"
                   value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="بحث عن طالب...">

            <button type="submit">بحث</button>

            <?php if ($search !== ""): ?>
                <a href="<?php echo htmlspecialchars(basename($_SERVER["PHP_SELF"])); ?>">إلغاء</a>
            <?php endif; ?>

        </form>

    </div>


    <!-- Student Cards -->

    <div class="students">

        <?php if ($count > 0) { ?>

            <?php for ($i = 0; $i < $count; $i++) { ?>

                <div class="student-card">

                    <?php
                    $photo = (string)$students[$i]["photo"];

                    // الصورة تُعرض فقط إذا كان الملف موجودًا فعلًا داخل مجلد uploads
                    $hasPhoto = $photo !== ""
                        && strpos($photo, "uploads/") === 0
                        && strpos($photo, "..") === false
                        && is_file(__DIR__ . "/" . $photo);
                    ?>

                    <?php if ($hasPhoto): ?>

                        <img src="<?php echo htmlspecialchars($photo); ?>"
                             alt="<?php echo htmlspecialchars($students[$i]['name']); ?>">

                    <?php else: ?>

                        <div class="no-photo">
                            <?php echo htmlspecialchars(mb_substr($students[$i]["name"], 0, 1)); ?>
                        </div>

                    <?php endif; ?>

                    <h3>

                        <?php echo htmlspecialchars($students[$i]["name"]); ?>

                    </h3>

                    <p>

                        رقم الطالب:
                        <?php echo (int)$students[$i]["id"]; ?>

                    </p>

                    <?php if ((int)$students[$i]["stata"] === 1): ?>

                        <span class="active">

                            نشط

                        </span>

                    <?php else: ?>

                        <span class="inactive">

                            غير نشط

                        </span>

                    <?php endif; ?>

                </div>

            <?php } ?>

        <?php } elseif ($search !== "") { ?>

            <div class="empty">

                <h3>لا توجد نتائج مطابقة للبحث</h3>

            </div>

        <?php } else { ?>

            <div class="empty">

                <h3>لا يوجد طلاب حتى الآن</h3>

                <p>ابدأ بإضافة طالب جديد</p>

            </div>

        <?php } ?>

    </div>

</div>


<!-- Add Student Modal -->

<div class="modal" id="addForm">

    <label for="formToggle" class="overlay"></label>

    <div class="form-box">

        <label for="formToggle" class="close">×</label>

        <h2>إضافة طالب جديد</h2>

        <p>أدخل بيانات الطالب</p>

        <?php if ($error !== ""): ?>
            <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST"
              action=""
              enctype="multipart/form-data">

            <label class="field-label">اسم الطالب</label>

            <input type="text"
                   name="_name"
                   maxlength="100"
                   value="<?php echo htmlspecialchars($oldName); ?>"
                   placeholder="اسم الطالب"
                   required>


            <label class="field-label">صورة الطالب</label>

            <input type="file"
                   name="_imge"
                   accept="image/jpeg,image/png,image/webp"
                   required>


            <label class="field-label">الحالة</label>

            <select name="_stat">

                <option value="1" <?php echo $oldStat === "1" ? "selected" : ""; ?>>نشط</option>

                <option value="0" <?php echo $oldStat === "0" ? "selected" : ""; ?>>غير نشط</option>

            </select>


            <button type="submit">

            

            </button>

        </form>

    </div>

</div>

</body>

</html>
