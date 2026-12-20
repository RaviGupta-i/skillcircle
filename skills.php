<?php

// ======================================================
// INCLUDES
// ======================================================

include("includes/db.php");
include("includes/auth.php");
include("includes/functions.php");

// ======================================================
// LOGIN CHECK
// ======================================================

check_login();

$user_id = (int) $_SESSION['user_id'];

// ======================================================
// ADD NEW SKILL
// ======================================================

if (isset($_POST['add_skill'])) {

    $skill_id = trim($_POST['skill_id'] ?? '');
    $custom_skill = trim($_POST['custom_skill'] ?? '');
    $relationship = trim($_POST['relationship'] ?? '');
    $level = trim($_POST['level'] ?? '');

    // --------------------------------------------------
    // OTHER / CUSTOM SKILL
    // --------------------------------------------------

    if ($skill_id === 'other') {

        if ($custom_skill === '') {
            echo "<script>
                alert('Please enter your custom skill.');
                window.location='skills.php';
            </script>";
            exit();
        }

        if (strlen($custom_skill) > 100) {
            echo "<script>
                alert('Skill name cannot be more than 100 characters.');
                window.location='skills.php';
            </script>";
            exit();
        }

        // Check existing skill
        $find_skill = mysqli_prepare(
            $conn,
            "SELECT id FROM skills WHERE name = ? LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $find_skill,
            "s",
            $custom_skill
        );

        mysqli_stmt_execute($find_skill);

        $find_result = mysqli_stmt_get_result($find_skill);

        if ($find_result && mysqli_num_rows($find_result) > 0) {

            $row = mysqli_fetch_assoc($find_result);

            $skill_id = (int) $row['id'];

        } else {

            // Create custom skill
            $category_id = 5;
            $type = "Hard";

            $insert_custom = mysqli_prepare(
                $conn,
                "INSERT INTO skills
                (category_id, name, type)
                VALUES (?, ?, ?)"
            );

            if (!$insert_custom) {
                die("Database Error: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $insert_custom,
                "iss",
                $category_id,
                $custom_skill,
                $type
            );

            if (!mysqli_stmt_execute($insert_custom)) {
                die("Unable to create skill: " . mysqli_error($conn));
            }

            $skill_id = mysqli_insert_id($conn);
        }

    } else {

        $skill_id = (int) $skill_id;

        if ($skill_id <= 0) {
            echo "<script>
                alert('Please select a skill.');
                window.location='skills.php';
            </script>";
            exit();
        }
    }

    // --------------------------------------------------
    // Relationship validation
    // --------------------------------------------------

    if (!in_array(
        $relationship,
        ['teaches', 'learns'],
        true
    )) {

        echo "<script>
            alert('Invalid skill type.');
            window.location='skills.php';
        </script>";

        exit();
    }

    // --------------------------------------------------
    // Level validation
    // --------------------------------------------------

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

        echo "<script>
            alert('Invalid skill level.');
            window.location='skills.php';
        </script>";

        exit();
    }

    // --------------------------------------------------
    // Duplicate check
    // --------------------------------------------------

    $check_stmt = mysqli_prepare(
        $conn,
        "SELECT id
         FROM user_skills
         WHERE user_id = ?
         AND skill_id = ?
         AND relationship = ?
         LIMIT 1"
    );

    if (!$check_stmt) {
        die("Database Error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $check_stmt,
        "iis",
        $user_id,
        $skill_id,
        $relationship
    );

    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);

    if (
        $check_result &&
        mysqli_num_rows($check_result) > 0
    ) {

        echo "<script>
            alert('This skill is already added.');
            window.location='skills.php';
        </script>";

        exit();
    }

    // --------------------------------------------------
    // Insert skill
    // --------------------------------------------------

    $insert_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO user_skills
        (
            user_id,
            skill_id,
            relationship,
            level
        )
        VALUES (?, ?, ?, ?)"
    );

    if (!$insert_stmt) {
        die("Database Error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $insert_stmt,
        "iiss",
        $user_id,
        $skill_id,
        $relationship,
        $level
    );

    if (mysqli_stmt_execute($insert_stmt)) {

        echo "<script>
            alert('Skill added successfully!');
            window.location='skills.php';
        </script>";

        exit();

    } else {

        die(
            "Database Error: " .
            mysqli_error($conn)
        );
    }
}

// ======================================================
// DELETE SKILL
// ======================================================

if (isset($_GET['delete_skill'])) {

    $delete_id = (int) $_GET['delete_skill'];

    if ($delete_id > 0) {

        $delete_stmt = mysqli_prepare(
            $conn,
            "DELETE FROM user_skills
             WHERE id = ?
             AND user_id = ?"
        );

        if (!$delete_stmt) {
            die("Database Error: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $delete_stmt,
            "ii",
            $delete_id,
            $user_id
        );

        mysqli_stmt_execute($delete_stmt);

        mysqli_stmt_close($delete_stmt);
    }

    header("Location: skills.php");
    exit();
}

// ======================================================
// FETCH MY SKILLS
// ======================================================

$my_skills_query = "
    SELECT
        us.id,
        us.skill_id,
        us.relationship,
        us.level,
        s.name AS skill_name,
        s.type AS skill_type
    FROM user_skills us
    INNER JOIN skills s
        ON us.skill_id = s.id
    WHERE us.user_id = ?
    ORDER BY
        us.relationship ASC,
        s.name ASC
";

$my_skills_stmt = mysqli_prepare(
    $conn,
    $my_skills_query
);

if (!$my_skills_stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $my_skills_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($my_skills_stmt);

$my_skills_result =
    mysqli_stmt_get_result($my_skills_stmt);

$teaches = [];
$learns = [];

while (
    $skill = mysqli_fetch_assoc(
        $my_skills_result
    )
) {

    if ($skill['relationship'] === 'teaches') {

        $teaches[] = $skill;

    } elseif (
        $skill['relationship'] === 'learns'
    ) {

        $learns[] = $skill;
    }
}

// ======================================================
// FETCH AVAILABLE SKILLS
// ======================================================

$skills_query = "
    SELECT
        id,
        name,
        type
    FROM skills
    ORDER BY name ASC
";

$skills_result = mysqli_query(
    $conn,
    $skills_query
);

if (!$skills_result) {
    die("Database Error: " . mysqli_error($conn));
}

// ======================================================
// FETCH MY CONNECTIONS
// ======================================================
//
// IMPORTANT:
// skill_requests DOES NOT HAVE skill_id.
// It has:
// sender_id
// receiver_id
// offer_skill_id
// want_skill_id
// status
//
// So we only use sender_id / receiver_id here.
// ======================================================

$connections_query = "
    SELECT
        sr.id AS request_id,
        sr.sender_id,
        sr.receiver_id,
        sr.status,

        CASE
            WHEN sr.sender_id = ?
            THEN receiver.id
            ELSE sender.id
        END AS connection_id,

        CASE
            WHEN sr.sender_id = ?
            THEN receiver.full_name
            ELSE sender.full_name
        END AS connection_name,

        CASE
            WHEN sr.sender_id = ?
            THEN receiver.username
            ELSE sender.username
        END AS connection_username,

        CASE
            WHEN sr.sender_id = ?
            THEN receiver.avatar
            ELSE sender.avatar
        END AS connection_avatar

    FROM skill_requests sr

    INNER JOIN users sender
        ON sender.id = sr.sender_id

    INNER JOIN users receiver
        ON receiver.id = sr.receiver_id

    WHERE
        (
            sr.sender_id = ?
            OR sr.receiver_id = ?
        )

    AND sr.status = 'accepted'

    ORDER BY sr.created_at DESC
";

$connections_stmt = mysqli_prepare(
    $conn,
    $connections_query
);

if (!$connections_stmt) {
    die(
        "Database Error: " .
        mysqli_error($conn)
    );
}

mysqli_stmt_bind_param(
    $connections_stmt,
    "iiiiii",
    $user_id,
    $user_id,
    $user_id,
    $user_id,
    $user_id,
    $user_id
);

mysqli_stmt_execute($connections_stmt);

$connections_result =
    mysqli_stmt_get_result(
        $connections_stmt
    );

$connections = [];

while (
    $connection = mysqli_fetch_assoc(
        $connections_result
    )
) {

    $connections[] = $connection;
}

// ======================================================
// HEADER
// ======================================================

include("includes/header.php");

?>

<!-- =====================================================
     MAIN CONTAINER
====================================================== -->

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex flex-col lg:flex-row gap-8">

        <!-- =================================================
             SIDEBAR
        ================================================== -->

        <div class="w-full lg:w-56 flex-shrink-0">

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-1">

                <a
                    href="profile.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm font-medium"
                >
                    <i class="fa-solid fa-user"></i>
                    My Profile
                </a>

                <a
                    href="skills.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl bg-blue-50 text-blue-700 font-semibold text-sm"
                >
                    <i class="fa-solid fa-graduation-cap"></i>
                    My Skills
                </a>

                <a
                    href="schedule.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm font-medium"
                >
                    <i class="fa-solid fa-calendar"></i>
                    Schedule
                </a>

                <a
                    href="logout.php"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl text-red-600 hover:bg-red-50 text-sm font-medium"
                >
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </div>

        </div>

        <!-- =================================================
             MAIN CONTENT
        ================================================== -->

        <div class="flex-grow min-w-0">

            <!-- PAGE HEADER -->

            <div class="mb-6">

                <h1 class="text-2xl font-bold text-slate-900">
                    My Skills & Connections
                </h1>

                <p class="text-sm text-slate-500 mt-1">
                    Manage your skills and view your connections.
                </p>

            </div>

            <!-- =================================================
                 MY SKILLS
            ================================================== -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-6">

                <div class="flex items-center justify-between mb-5">

                    <div>

                        <h2 class="font-bold text-slate-900 text-lg">
                            My Skills
                        </h2>

                        <p class="text-xs text-slate-500 mt-1">
                            Skills you teach or want to learn.
                        </p>

                    </div>

                    <i class="fa-solid fa-graduation-cap text-blue-600"></i>

                </div>

                <!-- =================================================
                     ADD SKILL
                ================================================== -->

                <form
                    method="POST"
                    action="skills.php"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end mb-8"
                >

                    <!-- SELECT SKILL -->

                    <div>

                        <label class="block text-xs font-semibold text-slate-600 mb-2">
                            Select Skill
                        </label>

                        <select
                            name="skill_id"
                            id="skillSelect"
                            onchange="toggleOtherSkill()"
                            required
                            class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                            <option value="">
                                Select a skill
                            </option>

                            <?php while (
                                $available_skill =
                                mysqli_fetch_assoc(
                                    $skills_result
                                )
                            ): ?>

                                <option
                                    value="<?php echo (int) $available_skill['id']; ?>"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $available_skill['name']
                                    );
                                    ?>

                                    -
                                    <?php
                                    echo htmlspecialchars(
                                        $available_skill['type']
                                    );
                                    ?>

                                </option>

                            <?php endwhile; ?>

                            <option value="other">
                                Other
                            </option>

                        </select>

                        <!-- CUSTOM SKILL -->

                        <input
                            type="text"
                            name="custom_skill"
                            id="customSkill"
                            maxlength="100"
                            placeholder="Enter your own skill"
                            class="hidden mt-3 w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                    </div>

                    <!-- RELATIONSHIP -->

                    <div>

                        <label class="block text-xs font-semibold text-slate-600 mb-2">
                            Skill Type
                        </label>

                        <select
                            name="relationship"
                            required
                            class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                            <option value="teaches">
                                I Teach
                            </option>

                            <option value="learns">
                                I Want to Learn
                            </option>

                        </select>

                    </div>

                    <!-- LEVEL -->

                    <div>

                        <label class="block text-xs font-semibold text-slate-600 mb-2">
                            Level
                        </label>

                        <select
                            name="level"
                            required
                            class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                            <option value="Beginner">
                                Beginner
                            </option>

                            <option value="Intermediate" selected>
                                Intermediate
                            </option>

                            <option value="Advanced">
                                Advanced
                            </option>

                            <option value="Expert">
                                Expert
                            </option>

                        </select>

                    </div>

                    <!-- BUTTON -->

                    <div>

                        <button
                            type="submit"
                            name="add_skill"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition"
                        >

                            <i class="fa-solid fa-plus mr-1"></i>

                            Add Skill

                        </button>

                    </div>

                </form>

                <!-- =================================================
                     TEACHING SKILLS
                ================================================== -->

                <?php if (count($teaches) > 0): ?>

                    <div class="mb-6">

                        <h3 class="font-semibold text-slate-800 mb-3">
                            Skills I Teach
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                            <?php foreach (
                                $teaches as $skill
                            ): ?>

                                <div class="flex items-center justify-between p-4 bg-blue-50 rounded-xl border border-blue-100">

                                    <div>

                                        <h4 class="font-semibold text-slate-900">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_name']
                                            );
                                            ?>

                                        </h4>

                                        <p class="text-xs text-slate-500 mt-1">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_type']
                                            );
                                            ?>

                                            •

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['level']
                                            );
                                            ?>

                                        </p>

                                    </div>

                                    <a
                                        href="skills.php?delete_skill=<?php echo (int) $skill['id']; ?>"
                                        onclick="return confirm('Are you sure you want to remove this skill?')"
                                        class="text-red-500 hover:text-red-700"
                                        title="Remove Skill"
                                    >

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endif; ?>

                <!-- =================================================
                     LEARNING SKILLS
                ================================================== -->

                <?php if (count($learns) > 0): ?>

                    <div>

                        <h3 class="font-semibold text-slate-800 mb-3">
                            Skills I Want to Learn
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                            <?php foreach (
                                $learns as $skill
                            ): ?>

                                <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-200">

                                    <div>

                                        <h4 class="font-semibold text-slate-900">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_name']
                                            );
                                            ?>

                                        </h4>

                                        <p class="text-xs text-slate-500 mt-1">

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['skill_type']
                                            );
                                            ?>

                                            •

                                            <?php
                                            echo htmlspecialchars(
                                                $skill['level']
                                            );
                                            ?>

                                        </p>

                                    </div>

                                    <a
                                        href="skills.php?delete_skill=<?php echo (int) $skill['id']; ?>"
                                        onclick="return confirm('Are you sure you want to remove this skill?')"
                                        class="text-red-500 hover:text-red-700"
                                        title="Remove Skill"
                                    >

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                <?php endif; ?>

                <?php if (
                    count($teaches) === 0 &&
                    count($learns) === 0
                ): ?>

                    <div class="text-center py-8 text-slate-400">

                        <i class="fa-solid fa-graduation-cap text-3xl mb-3"></i>

                        <p class="text-sm">
                            No skills added yet.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <!-- =================================================
                 MY CONNECTIONS
            ================================================== -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">

                <div class="flex items-center justify-between mb-5">

                    <div>

                        <h2 class="font-bold text-slate-900 text-lg">
                            My Connections
                        </h2>

                        <p class="text-xs text-slate-500 mt-1">
                            People you are connected with.
                        </p>

                    </div>

                    <span class="text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-semibold">

                        <?php echo count($connections); ?>

                        Connections

                    </span>

                </div>

                <?php if (count($connections) > 0): ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <?php foreach (
                            $connections as $connection
                        ): ?>

                            <div class="p-4 border border-slate-200 rounded-xl hover:shadow-sm transition">

                                <div class="flex items-center gap-4">

                                    <!-- PROFILE IMAGE -->

                                    <div class="flex-shrink-0">

                                        <?php
                                        $avatar =
                                            !empty(
                                                $connection[
                                                    'connection_avatar'
                                                ]
                                            )
                                                ? $connection[
                                                    'connection_avatar'
                                                ]
                                                : 'uploads/default.png';
                                        ?>

                                        <img
                                            src="<?php echo htmlspecialchars($avatar); ?>"
                                            alt="Profile"
                                            class="w-14 h-14 rounded-full object-cover border border-slate-200"
                                            onerror="this.src='uploads/default.png';"
                                        >

                                    </div>

                                    <!-- NAME -->

                                    <div class="flex-grow min-w-0">

                                        <h3 class="font-bold text-slate-900 truncate">

                                            <?php
                                            echo htmlspecialchars(
                                                $connection[
                                                    'connection_name'
                                                ]
                                            );
                                            ?>

                                        </h3>

                                        <p class="text-xs text-slate-500 truncate">

                                            @<?php
                                            echo htmlspecialchars(
                                                $connection[
                                                    'connection_username'
                                                ]
                                            );
                                            ?>

                                        </p>

                                        <!-- STATUS -->

                                        <span class="inline-flex items-center gap-1 mt-2 text-xs bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full font-semibold">

                                            <i class="fa-solid fa-circle-check"></i>

                                            <?php
                                            echo ucfirst(
                                                htmlspecialchars(
                                                    $connection[
                                                        'status'
                                                    ]
                                                )
                                            );
                                            ?>

                                        </span>

                                    </div>

                                </div>

                                <!-- ACTION -->

                                <div class="mt-4 pt-3 border-t border-slate-100">

                                    <a
                                        href="profile.php?id=<?php echo (int) $connection['connection_id']; ?>"
                                        class="inline-flex items-center justify-center gap-2 w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition"
                                    >

                                        <i class="fa-solid fa-user"></i>

                                        View Profile

                                    </a>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="text-center py-10">

                        <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-4">

                            <i class="fa-solid fa-user-group text-slate-500 text-xl"></i>

                        </div>

                        <h3 class="font-semibold text-slate-700">
                            No Connections Yet
                        </h3>

                        <p class="text-sm text-slate-500 mt-1">
                            Your accepted connections will appear here.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<!-- =====================================================
     OTHER SKILL JAVASCRIPT
====================================================== -->

<script>

function toggleOtherSkill() {

    const select =
        document.getElementById('skillSelect');

    const customInput =
        document.getElementById('customSkill');

    if (!select || !customInput) {
        return;
    }

    if (select.value === 'other') {

        customInput.classList.remove('hidden');

        customInput.required = true;

        customInput.focus();

    } else {

        customInput.classList.add('hidden');

        customInput.required = false;

        customInput.value = '';
    }
}

</script>

<?php

// ======================================================
// FOOTER
// ======================================================

include("includes/footer.php");

?>