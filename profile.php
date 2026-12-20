<?php

// =====================================================
// DATABASE / AUTH / FUNCTIONS
// =====================================================

include("includes/db.php");
include("includes/auth.php");
include("includes/functions.php");


// =====================================================
// LOGIN CHECK
// =====================================================

check_login();

$user_id = (int) $_SESSION['user_id'];


// =====================================================
// CHECK USER STILL EXISTS
// =====================================================

$user_exists_query = "
    SELECT id
    FROM users
    WHERE id = ?
    LIMIT 1
";

$user_exists_stmt = mysqli_prepare($conn, $user_exists_query);

if (!$user_exists_stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $user_exists_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($user_exists_stmt);

$user_exists_result = mysqli_stmt_get_result(
    $user_exists_stmt
);

if (!$user_exists_result || mysqli_num_rows($user_exists_result) === 0) {

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();

    header("Location: login.php?deleted=1");
    exit();
}


/// =====================================================
// PROFILE PHOTO UPLOAD
// =====================================================

if (isset($_POST['upload_photo'])) {

    if (
        !isset($_FILES['avatar']) ||
        $_FILES['avatar']['error'] !== UPLOAD_ERR_OK
    ) {
        die("Please select a valid image.");
    }

    $file = $_FILES['avatar'];

    // Maximum 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        die("Image size must be less than 5MB.");
    }

    // Check MIME type
    $file_type = mime_content_type($file['tmp_name']);

    $allowed_types = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif'
    ];

    if (!in_array($file_type, $allowed_types, true)) {
        die("Invalid image type. Please upload JPG, PNG, WEBP or GIF.");
    }

    // Check actual image
    $image_info = getimagesize($file['tmp_name']);

    if ($image_info === false) {
        die("Uploaded file is not a valid image.");
    }

    $width  = $image_info[0];
    $height = $image_info[1];

    // =================================================
    // UPLOAD DIRECTORY
    // =================================================

    $folder = __DIR__ . "/uploads/";

    if (!is_dir($folder)) {
        if (!mkdir($folder, 0755, true)) {
            die("Unable to create uploads folder.");
        }
    }

    // =================================================
    // CREATE UNIQUE FILE NAME
    // =================================================

    $filename = "avatar_" . $user_id . "_" . time() . ".jpg";

    $physical_path = $folder . $filename;
    $database_path = "uploads/" . $filename;

    // =================================================
    // CREATE SOURCE IMAGE
    // =================================================

    switch ($file_type) {

        case 'image/jpeg':
            $source_image = imagecreatefromjpeg($file['tmp_name']);
            break;

        case 'image/png':
            $source_image = imagecreatefrompng($file['tmp_name']);
            break;

        case 'image/webp':
            $source_image = imagecreatefromwebp($file['tmp_name']);
            break;

        case 'image/gif':
            $source_image = imagecreatefromgif($file['tmp_name']);
            break;

        default:
            $source_image = false;
    }

    if (!$source_image) {
        die("Unable to process uploaded image.");
    }

    // =================================================
    // RESIZE IMAGE
    // =================================================

    $max_size = 500;

    if ($width > $height) {

        $new_width = $max_size;
        $new_height = (int) round(
            ($height / $width) * $max_size
        );

    } else {

        $new_height = $max_size;
        $new_width = (int) round(
            ($width / $height) * $max_size
        );
    }

    // Don't enlarge small images
    if ($width <= $max_size && $height <= $max_size) {
        $new_width  = $width;
        $new_height = $height;
    }

    $new_image = imagecreatetruecolor(
        $new_width,
        $new_height
    );

    // White background
    $white = imagecolorallocate(
        $new_image,
        255,
        255,
        255
    );

    imagefill(
        $new_image,
        0,
        0,
        $white
    );

    // Resize
    imagecopyresampled(
        $new_image,
        $source_image,
        0,
        0,
        0,
        0,
        $new_width,
        $new_height,
        $width,
        $height
    );

    // =================================================
    // SAVE COMPRESSED JPG
    // =================================================

    if (!imagejpeg(
        $new_image,
        $physical_path,
        80
    )) {

        imagedestroy($source_image);
        imagedestroy($new_image);

        die("Unable to save profile image.");
    }

    // Free memory
    imagedestroy($source_image);
    imagedestroy($new_image);

    // =================================================
    // GET OLD AVATAR
    // =================================================

    $old_avatar = null;

    $old_stmt = mysqli_prepare(
        $conn,
        "SELECT avatar FROM users WHERE id = ? LIMIT 1"
    );

    if ($old_stmt) {

        mysqli_stmt_bind_param(
            $old_stmt,
            "i",
            $user_id
        );

        mysqli_stmt_execute($old_stmt);

        $old_result = mysqli_stmt_get_result($old_stmt);

        if (
            $old_result &&
            ($old_row = mysqli_fetch_assoc($old_result))
        ) {
            $old_avatar = $old_row['avatar'];
        }

        mysqli_stmt_close($old_stmt);
    }

    // =================================================
    // UPDATE DATABASE
    // =================================================

    $update_avatar = mysqli_prepare(
        $conn,
        "UPDATE users
         SET avatar = ?
         WHERE id = ?"
    );

    if (!$update_avatar) {

        if (file_exists($physical_path)) {
            unlink($physical_path);
        }

        die(
            "Database Error: " .
            mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param(
        $update_avatar,
        "si",
        $database_path,
        $user_id
    );

    $updated = mysqli_stmt_execute($update_avatar);

    mysqli_stmt_close($update_avatar);

    // =================================================
    // IF DATABASE UPDATE FAILED
    // =================================================

    if (!$updated) {

        if (file_exists($physical_path)) {
            unlink($physical_path);
        }

        die(
            "Database Error: " .
            mysqli_error($conn)
        );
    }

    // =================================================
    // DELETE OLD LOCAL AVATAR
    // =================================================

    if (
        !empty($old_avatar) &&
        strpos($old_avatar, 'uploads/') === 0 &&
        $old_avatar !== 'uploads/default.png'
    ) {

        $old_file = __DIR__ . "/" . $old_avatar;

        if (
            file_exists($old_file) &&
            realpath($old_file) !== realpath($physical_path)
        ) {
            @unlink($old_file);
        }
    }

    // =================================================
    // REDIRECT
    // =================================================

    header("Location: profile.php?photo=updated");
    exit();
}
// =====================================================
// ADD NEW SKILL
// =====================================================

if (isset($_POST['add_skill'])) {

    $skill_id = isset($_POST['skill_id'])
        ? trim($_POST['skill_id'])
        : '';

    $custom_skill = isset($_POST['custom_skill'])
        ? trim($_POST['custom_skill'])
        : '';

    $relationship = isset($_POST['relationship'])
        ? trim($_POST['relationship'])
        : '';

    $level = isset($_POST['level'])
        ? trim($_POST['level'])
        : 'Intermediate';


    // =================================================
    // VALIDATE RELATIONSHIP
    // =================================================

    if (!in_array(
        $relationship,
        ['teaches', 'learns'],
        true
    )) {

        die("Invalid skill relationship.");
    }


    // =================================================
    // VALIDATE LEVEL
    // =================================================

    if (!in_array(
        $level,
        [
            'Beginner',
            'Intermediate',
            'Advanced',
            'Expert'
        ],
        true
    )) {

        die("Invalid skill level.");
    }


    // =================================================
    // OTHER / CUSTOM SKILL
    // =================================================

    if ($skill_id === 'other') {

        if ($custom_skill === '') {
            die("Please enter your custom skill.");
        }

        if (mb_strlen($custom_skill) > 100) {
            die("Skill name cannot be more than 100 characters.");
        }


        // ---------------------------------------------
        // Check whether custom skill already exists
        // ---------------------------------------------

        $find_custom = mysqli_prepare(
            $conn,
            "SELECT id
             FROM skills
             WHERE LOWER(name) = LOWER(?)
             LIMIT 1"
        );

        if (!$find_custom) {
            die("Database Error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $find_custom,
            "s",
            $custom_skill
        );

        mysqli_stmt_execute($find_custom);

        $custom_result = mysqli_stmt_get_result(
            $find_custom
        );


        if (
            $custom_result &&
            mysqli_num_rows($custom_result) > 0
        ) {

            $custom_row =
                mysqli_fetch_assoc($custom_result);

            $skill_id = (int) $custom_row['id'];

        } else {

            // -----------------------------------------
            // Create new custom skill
            // Category 5 = Other Skills
            // -----------------------------------------

            $category_id = 5;

            $skill_type = 'Hard';

            $insert_skill = mysqli_prepare(
                $conn,
                "INSERT INTO skills
                (
                    category_id,
                    name,
                    type
                )
                VALUES (?, ?, ?)"
            );

            if (!$insert_skill) {
                die(
                    "Database Error: " .
                    mysqli_error($conn)
                );
            }

            mysqli_stmt_bind_param(
                $insert_skill,
                "iss",
                $category_id,
                $custom_skill,
                $skill_type
            );

            if (!mysqli_stmt_execute($insert_skill)) {

                die(
                    "Unable to create skill: " .
                    mysqli_error($conn)
                );
            }

            $skill_id = mysqli_insert_id($conn);
        }

    } else {

        // =================================================
        // NORMAL EXISTING SKILL
        // =================================================

        $skill_id = (int) $skill_id;

        if ($skill_id <= 0) {
            die("Please select a skill.");
        }
    }


    // =================================================
    // CHECK DUPLICATE USER SKILL
    // =================================================

    $check_skill = mysqli_prepare(
        $conn,
        "SELECT id
         FROM user_skills
         WHERE user_id = ?
         AND skill_id = ?
         AND relationship = ?
         LIMIT 1"
    );

    if (!$check_skill) {
        die("Database Error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $check_skill,
        "iis",
        $user_id,
        $skill_id,
        $relationship
    );

    mysqli_stmt_execute($check_skill);

    $duplicate_result =
        mysqli_stmt_get_result($check_skill);


    if (
        $duplicate_result &&
        mysqli_num_rows($duplicate_result) > 0
    ) {

        echo "
        <script>
            alert('This skill is already added.');
            window.location='profile.php';
        </script>
        ";

        exit();
    }


    // =================================================
    // INSERT USER SKILL
    // =================================================

    $insert_user_skill = mysqli_prepare(
        $conn,
        "INSERT INTO user_skills
        (
            user_id,
            skill_id,
            relationship,
            level,
            swaps_count,
            progress_percent,
            is_verified
        )
        VALUES (?, ?, ?, ?, 0, 0, 0)"
    );

    if (!$insert_user_skill) {

        die(
            "Database Error: " .
            mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param(
        $insert_user_skill,
        "iiss",
        $user_id,
        $skill_id,
        $relationship,
        $level
    );

    if (mysqli_stmt_execute($insert_user_skill)) {

        header("Location: profile.php?skill=added");
        exit();

    } else {

        die(
            "Database Error: " .
            mysqli_error($conn)
        );
    }
}


// =====================================================
// DELETE USER SKILL
// =====================================================

if (isset($_GET['delete_skill'])) {

    $delete_id = (int) $_GET['delete_skill'];

    if ($delete_id > 0) {

        $delete_skill = mysqli_prepare(
            $conn,
            "DELETE FROM user_skills
             WHERE id = ?
             AND user_id = ?"
        );

        if ($delete_skill) {

            mysqli_stmt_bind_param(
                $delete_skill,
                "ii",
                $delete_id,
                $user_id
            );

            mysqli_stmt_execute($delete_skill);
        }
    }

    header("Location: profile.php?skill=deleted");
    exit();
}


// =====================================================
// GET USER DATA
// =====================================================

$user_query = "
    SELECT *
    FROM users
    WHERE id = ?
    LIMIT 1
";

$user_stmt = mysqli_prepare(
    $conn,
    $user_query
);

if (!$user_stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $user_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($user_stmt);

$user_result =
    mysqli_stmt_get_result($user_stmt);

$user_data =
    mysqli_fetch_assoc($user_result);


if (!$user_data) {

    $_SESSION = [];

    session_destroy();

    header("Location: login.php?deleted=1");
    exit();
}


// =====================================================
// GET ALL AVAILABLE SKILLS
// =====================================================

$skills_query = "
    SELECT
        s.id,
        s.name,
        s.type,
        c.name AS category_name
    FROM skills s
    LEFT JOIN categories c
        ON s.category_id = c.id
    ORDER BY
        c.name ASC,
        s.name ASC
";

$skills_result = mysqli_query(
    $conn,
    $skills_query
);

if (!$skills_result) {

    die(
        "Database Error: " .
        mysqli_error($conn)
    );
}


// =====================================================
// GET USER SKILLS
// =====================================================

$user_skills_query = "
    SELECT
        us.id,
        us.skill_id,
        us.relationship,
        us.level,
        us.swaps_count,
        us.progress_percent,
        us.is_verified,

        s.name AS skill_name,
        s.type AS skill_type,

        c.name AS category_name

    FROM user_skills us

    INNER JOIN skills s
        ON us.skill_id = s.id

    LEFT JOIN categories c
        ON s.category_id = c.id

    WHERE us.user_id = ?

    ORDER BY
        us.relationship ASC,
        s.name ASC
";

$user_skills_stmt = mysqli_prepare(
    $conn,
    $user_skills_query
);

if (!$user_skills_stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $user_skills_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute(
    $user_skills_stmt
);

$user_skills_result =
    mysqli_stmt_get_result(
        $user_skills_stmt
    );

if (!$user_skills_result) {

    die(
        "Database Error: " .
        mysqli_error($conn)
    );
}


// =====================================================
// SEPARATE TEACHING / LEARNING SKILLS
// =====================================================

$teaches = [];
$learns = [];

while (
    $skill = mysqli_fetch_assoc(
        $user_skills_result
    )
) {

    if ($skill['relationship'] === 'teaches') {

        $teaches[] = $skill;

    } elseif ($skill['relationship'] === 'learns') {

        $learns[] = $skill;
    }
}


// =====================================================
// HEADER
// =====================================================

include("includes/header.php");

?>

<!-- =====================================================
     PAGE
===================================================== -->

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex flex-col lg:flex-row gap-8">

        <!-- =================================================
             SIDEBAR
        ================================================== -->

        <div class="w-full lg:w-56 flex-shrink-0">

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow space-y-1">

                <a
                    href="profile.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl bg-blue-50 text-blue-700 font-semibold text-sm"
                >
                    <i class="fa-solid fa-user"></i>
                    My Profile
                </a>

                <a
                    href="skills.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm"
                >
                    <i class="fa-solid fa-graduation-cap"></i>
                    My Skills
                </a>

                <a
                    href="schedule.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm"
                >
                    <i class="fa-solid fa-calendar"></i>
                    Schedule
                </a>

                <a
                    href="logout.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-red-600 hover:bg-red-50 text-sm"
                >
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </div>

        </div>


        <!-- =================================================
             MAIN CONTENT
        ================================================== -->

        <div class="flex-grow">


            <!-- =================================================
                 PROFILE HEADER
            ================================================== -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow flex flex-col sm:flex-row items-center gap-6">

                <!-- PROFILE IMAGE -->

                <div class="text-center">

                    <?php
$profile_avatar = !empty($user_data['avatar'])
    ? trim($user_data['avatar'])
    : 'uploads/default.png';

if (
    !preg_match('/^https?:\/\//i', $profile_avatar) &&
    !file_exists(__DIR__ . '/' . $profile_avatar)
) {
    $profile_avatar = 'uploads/default.png';
}
?>

<img
    src="<?php echo htmlspecialchars($profile_avatar); ?>"
    alt="Profile Photo"
    id="profileImage"
    onclick="openImageModal()"
    class="w-24 h-24 rounded-full object-cover border-2 border-blue-600 cursor-pointer hover:opacity-90 transition"
    width="96"
    height="96"
    loading="eager"
    decoding="async"
    onerror="this.onerror=null;this.src='uploads/default.png';"
>

                    <p class="text-xs text-slate-400 mt-2">
                        Click photo to view
                    </p>

                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        class="mt-3"
                    >

                        <input
                            type="file"
                            name="avatar"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            class="text-sm"
                            required
                        >

                        <br>

                        <button
                            type="submit"
                            name="upload_photo"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg mt-2 transition"
                        >
                            <i class="fa-solid fa-upload mr-1"></i>
                            Upload Photo
                        </button>

                    </form>

                </div>


                <!-- USER INFO -->

                <div class="text-center sm:text-left">

                    <h1 class="text-2xl font-bold text-slate-900">

                        <?php
                        echo htmlspecialchars(
                            $user_data['full_name']
                        );
                        ?>

                    </h1>

                    <p class="text-sm text-slate-500 mt-1">

                        @<?php
                        echo htmlspecialchars(
                            $user_data['username']
                        );
                        ?>

                    </p>

                    <p class="text-sm text-slate-600 mt-3">

                        <?php

                        echo !empty(
                            $user_data['bio']
                        )
                            ? htmlspecialchars(
                                $user_data['bio']
                            )
                            : "Passionate learner and mentor on SkillSwap.";

                        ?>

                    </p>

                    <p class="text-xs text-slate-400 mt-2">

                        <i class="fa-solid fa-location-dot"></i>

                        <?php

                        echo !empty(
                            $user_data['location']
                        )
                            ? htmlspecialchars(
                                $user_data['location']
                            )
                            : "Online";

                        ?>

                    </p>

                </div>

            </div>


            <!-- =================================================
                 SKILLS I TEACH
            ================================================== -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow mt-6">

                <div class="flex items-center justify-between mb-5">

                    <h2 class="font-bold text-slate-900">
                        Skills I Teach
                    </h2>

                    <span class="text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-semibold">

                        <?php echo count($teaches); ?>

                        Skills

                    </span>

                </div>


                <?php if (count($teaches) > 0): ?>

                    <div class="grid sm:grid-cols-2 gap-4">

                        <?php foreach ($teaches as $skill): ?>

                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">

                                <div class="flex items-start justify-between gap-3">

                                    <div>

                                        <h4 class="font-bold text-slate-900">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_name']
                                            );
                                            ?>

                                        </h4>

                                        <p class="text-xs text-slate-500 mt-1">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['level']
                                            );
                                            ?>

                                            •

                                            <?php
                                            echo (int)
                                                $skill['swaps_count'];
                                            ?>

                                            swaps

                                        </p>


                                        <?php if (
                                            !empty(
                                                $skill['category_name']
                                            )
                                        ): ?>

                                            <p class="text-xs text-slate-400 mt-1">

                                                <?php
                                                echo htmlspecialchars(
                                                    $skill['category_name']
                                                );
                                                ?>

                                            </p>

                                        <?php endif; ?>


                                        <?php if (
                                            !empty(
                                                $skill['is_verified']
                                            )
                                        ): ?>

                                            <span class="inline-flex items-center gap-1 mt-2 text-xs text-emerald-600 font-semibold">

                                                <i class="fa-solid fa-circle-check"></i>

                                                Verified

                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <!-- DELETE -->

                                    <a
                                        href="profile.php?delete_skill=<?php echo (int)$skill['id']; ?>"
                                        onclick="return confirm('Are you sure you want to remove this skill?')"
                                        class="text-red-500 hover:text-red-700 text-xs"
                                        title="Remove Skill"
                                    >

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="text-center py-8 text-slate-400">

                        <i class="fa-solid fa-graduation-cap text-2xl mb-2"></i>

                        <p class="text-sm">
                            You haven't added any teaching skills yet.
                        </p>

                    </div>

                <?php endif; ?>

            </div>


            <!-- =================================================
                 SKILLS I WANT TO LEARN
            ================================================== -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow mt-6">

                <div class="flex items-center justify-between mb-5">

                    <h2 class="font-bold text-slate-900">
                        Skills I Want to Learn
                    </h2>

                    <span class="text-xs bg-slate-100 text-slate-700 px-3 py-1 rounded-full font-semibold">

                        <?php echo count($learns); ?>

                        Skills

                    </span>

                </div>


                <?php if (count($learns) > 0): ?>

                    <div class="grid sm:grid-cols-2 gap-4">

                        <?php foreach ($learns as $skill): ?>

                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">

                                <div class="flex items-start justify-between gap-3">

                                    <div>

                                        <h4 class="font-bold text-slate-900">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_name']
                                            );
                                            ?>

                                        </h4>


                                        <p class="text-xs text-slate-500 mt-1">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['level']
                                            );
                                            ?>

                                            •

                                            <?php
                                            echo (int)
                                                $skill['progress_percent'];
                                            ?>

                                            % progress

                                        </p>


                                        <?php if (
                                            !empty(
                                                $skill['category_name']
                                            )
                                        ): ?>

                                            <p class="text-xs text-slate-400 mt-1">

                                                <?php
                                                echo htmlspecialchars(
                                                    $skill['category_name']
                                                );
                                                ?>

                                            </p>

                                        <?php endif; ?>


                                        <?php if (
                                            !empty(
                                                $skill['is_verified']
                                            )
                                        ): ?>

                                            <span class="inline-flex items-center gap-1 mt-2 text-xs text-emerald-600 font-semibold">

                                                <i class="fa-solid fa-circle-check"></i>

                                                Verified

                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <!-- DELETE -->

                                    <a
                                        href="profile.php?delete_skill=<?php echo (int)$skill['id']; ?>"
                                        onclick="return confirm('Are you sure you want to remove this skill?')"
                                        class="text-red-500 hover:text-red-700 text-xs"
                                        title="Remove Skill"
                                    >

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="text-center py-8 text-slate-400">

                        <i class="fa-solid fa-book-open text-2xl mb-2"></i>

                        <p class="text-sm">
                            You haven't added any learning skills yet.
                        </p>

                    </div>

                <?php endif; ?>

            </div>


        </div>

    </div>

</div>


<!-- =====================================================
     PROFILE IMAGE MODAL
===================================================== -->

<div
    id="imageModal"
    class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4"
    onclick="closeImageModal(event)"
>

    <div class="relative max-w-2xl max-h-[90vh]">

        <button
            type="button"
            onclick="closeImageModal()"
            class="absolute -top-4 -right-4 w-10 h-10 bg-white text-slate-800 rounded-full shadow-lg text-xl font-bold hover:bg-slate-100 transition z-10"
        >
            &times;
        </button>


        <img
            id="modalProfileImage"
            src=""
            alt="Profile Photo"
            class="max-w-full max-h-[85vh] rounded-2xl object-contain shadow-2xl border-4 border-white"
            onclick="event.stopPropagation()"
        >

    </div>

</div>


<script>

// =====================================================
// OTHER SKILL TOGGLE
// =====================================================

function toggleOtherSkill() {

    const select =
        document.getElementById('skillSelect');

    const customInput =
        document.getElementById('customSkill');

    const customHelp =
        document.getElementById('customSkillHelp');


    if (!select || !customInput) {
        return;
    }


    if (select.value === 'other') {

        customInput.classList.remove('hidden');

        customInput.required = true;

        if (customHelp) {
            customHelp.classList.remove('hidden');
        }

        customInput.focus();

    } else {

        customInput.classList.add('hidden');

        customInput.required = false;

        customInput.value = '';

        if (customHelp) {
            customHelp.classList.add('hidden');
        }
    }
}


// =====================================================
// OPEN PROFILE IMAGE
// =====================================================

function openImageModal() {

    const image =
        document.getElementById('profileImage');

    const modal =
        document.getElementById('imageModal');

    const modalImage =
        document.getElementById('modalProfileImage');


    if (!image || !modal || !modalImage) {
        return;
    }


    modalImage.src = image.src;

    modal.classList.remove('hidden');

    document.body.classList.add(
        'overflow-hidden'
    );
}


// =====================================================
// CLOSE PROFILE IMAGE
// =====================================================

function closeImageModal(event) {

    if (
        event &&
        event.target.id !== 'imageModal'
    ) {
        return;
    }


    const modal =
        document.getElementById('imageModal');


    if (!modal) {
        return;
    }


    modal.classList.add('hidden');

    document.body.classList.remove(
        'overflow-hidden'
    );
}


// =====================================================
// ESC KEY
// =====================================================

document.addEventListener(
    'keydown',
    function(event) {

        if (event.key === 'Escape') {

            const modal =
                document.getElementById('imageModal');

            if (modal) {

                modal.classList.add('hidden');

                document.body.classList.remove(
                    'overflow-hidden'
                );
            }
        }
    }
);

</script>


<?php include("includes/footer.php"); ?>