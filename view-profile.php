<?php

include("includes/db.php");
include("includes/auth.php");
include("includes/functions.php");

check_login();

include("includes/header.php");


$current_user_id = (int) $_SESSION['user_id'];

// =====================================================
// GET PROFILE USER ID
// =====================================================

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid profile.");
}

$profile_id = (int) $_GET['id'];


// =====================================================
// FETCH USER
// =====================================================

$user_query = "
    SELECT
        id,
        full_name,
        username,
        email,
        role,
        avatar,
        bio,
        badge,
        rating,
        location,
        created_at
    FROM users
    WHERE id = $profile_id
    AND role != 'admin'
    LIMIT 1
";

$user_result = mysqli_query($conn, $user_query);

if (!$user_result) {
    die("Database Error: " . mysqli_error($conn));
}

if (mysqli_num_rows($user_result) === 0) {
    die("User profile not found.");
}

$user = mysqli_fetch_assoc($user_result);


// =====================================================
// FETCH SKILLS
// =====================================================

$skills_query = "
    SELECT
        us.id,
        us.skill_id,
        us.relationship,
        us.level,
        us.swaps_count,
        us.progress_percent,
        us.is_verified,
        s.name AS skill_name,
        s.type AS skill_type
    FROM user_skills us
    INNER JOIN skills s
        ON us.skill_id = s.id
    WHERE us.user_id = $profile_id
    ORDER BY s.name ASC
";

$skills_result = mysqli_query($conn, $skills_query);

if (!$skills_result) {
    die("Database Error: " . mysqli_error($conn));
}


$teaches = [];
$learns = [];

while ($skill = mysqli_fetch_assoc($skills_result)) {

    if ($skill['relationship'] === 'teaches') {
        $teaches[] = $skill;
    }

    if ($skill['relationship'] === 'learns') {
        $learns[] = $skill;
    }
}


// =====================================================
// DEFAULT AVATAR
// =====================================================

$avatar = !empty($user['avatar'])
    ? $user['avatar']
    : 'uploads/default.png';


// =====================================================
// SEND REQUEST
// =====================================================

$request_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_request'])) {

    $offer_skill_id = isset($_POST['offer_skill_id'])
        ? (int) $_POST['offer_skill_id']
        : 0;

    $want_skill_id = isset($_POST['want_skill_id'])
        ? (int) $_POST['want_skill_id']
        : 0;

    $request_message = trim($_POST['message'] ?? '');

    if ($current_user_id === $profile_id) {

        echo "<script>
            alert('You cannot send a request to yourself.');
        </script>";

    } elseif ($offer_skill_id <= 0 || $want_skill_id <= 0) {

        echo "<script>
            alert('Please select both skills.');
        </script>";

    } else {

        // Check duplicate pending request

        $check_stmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM skill_requests
             WHERE sender_id = ?
             AND receiver_id = ?
             AND offer_skill_id = ?
             AND want_skill_id = ?
             AND status = 'pending'
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $check_stmt,
            "iiii",
            $current_user_id,
            $profile_id,
            $offer_skill_id,
            $want_skill_id
        );

        mysqli_stmt_execute($check_stmt);

        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {

            echo "<script>
                alert('You already sent this request.');
            </script>";

        } else {

            $insert_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO skill_requests
                (
                    sender_id,
                    receiver_id,
                    offer_skill_id,
                    want_skill_id,
                    status,
                    message
                )
                VALUES (?, ?, ?, ?, 'pending', ?)"
            );

            mysqli_stmt_bind_param(
                $insert_stmt,
                "iiiis",
                $current_user_id,
                $profile_id,
                $offer_skill_id,
                $want_skill_id,
                $request_message
            );

            if (mysqli_stmt_execute($insert_stmt)) {

                echo "<script>
                    alert('Skill swap request sent successfully!');
                    window.location='view-profile.php?id=$profile_id';
                </script>";

                exit();

            } else {

                echo "<script>
                    alert('Failed to send request.');
                </script>";
            }
        }
    }
}

?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- =====================================================
         PROFILE HEADER
    ====================================================== -->

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

        <div class="flex flex-col md:flex-row items-center md:items-start gap-6">

            <!-- Profile Image -->

            <img
                src="<?php echo htmlspecialchars($avatar); ?>"
                alt="<?php echo htmlspecialchars($user['full_name']); ?>"
                class="w-32 h-32 rounded-full object-cover border-4 border-blue-100"
            >


            <!-- User Information -->

            <div class="flex-grow text-center md:text-left">

                <div class="flex flex-col md:flex-row md:items-center gap-2">

                    <h1 class="text-2xl font-bold text-slate-900">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </h1>

                    <?php if (!empty($user['badge'])): ?>

                        <span class="inline-flex w-fit mx-auto md:mx-0 text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-semibold">
                            <?php echo htmlspecialchars($user['badge']); ?>
                        </span>

                    <?php endif; ?>

                </div>


                <p class="text-sm text-slate-500 mt-1">
                    @<?php echo htmlspecialchars($user['username']); ?>
                </p>


                <p class="text-sm text-slate-600 mt-4">
                    <?php
                    echo !empty($user['bio'])
                        ? htmlspecialchars($user['bio'])
                        : 'No bio added yet.';
                    ?>
                </p>


                <div class="flex flex-wrap justify-center md:justify-start gap-4 mt-4 text-xs text-slate-500">

                    <span>
                        <i class="fa-solid fa-location-dot mr-1 text-blue-600"></i>
                        <?php echo htmlspecialchars($user['location'] ?? 'Online'); ?>
                    </span>

                    <span>
                        <i class="fa-solid fa-star mr-1 text-amber-400"></i>
                        <?php echo htmlspecialchars($user['rating'] ?? '5.00'); ?>
                    </span>

                    <span>
                        <i class="fa-solid fa-calendar mr-1"></i>
                        Joined <?php echo date('M Y', strtotime($user['created_at'])); ?>
                    </span>

                </div>

            </div>


            <!-- Request Button -->

            <?php if ($current_user_id != $profile_id): ?>

                <button
                    onclick="document.getElementById('requestModal').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition"
                >
                    <i class="fa-solid fa-right-left mr-2"></i>
                    Send Skill Request
                </button>

            <?php endif; ?>

        </div>

    </div>


    <!-- =====================================================
         SKILLS SECTION
    ====================================================== -->

    <div class="grid lg:grid-cols-2 gap-6 mt-6">


        <!-- =================================================
             SKILLS I TEACH
        ================================================== -->

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

            <div class="flex items-center justify-between mb-5">

                <h2 class="font-bold text-slate-900">
                    <i class="fa-solid fa-chalkboard-user text-blue-600 mr-2"></i>
                    Skills I Teach
                </h2>

                <span class="text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-semibold">
                    <?php echo count($teaches); ?>
                </span>

            </div>


            <?php if (count($teaches) > 0): ?>

                <div class="space-y-3">

                    <?php foreach ($teaches as $skill): ?>

                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">

                            <div class="flex items-center justify-between gap-3">

                                <div>

                                    <h3 class="font-semibold text-slate-900">
                                        <?php echo htmlspecialchars($skill['skill_name']); ?>
                                    </h3>

                                    <p class="text-xs text-slate-500 mt-1">
                                        <?php echo htmlspecialchars($skill['skill_type']); ?>
                                    </p>

                                </div>


                                <span class="text-xs bg-blue-100 text-blue-700 px-2.5 py-1 rounded-lg font-semibold">
                                    <?php echo htmlspecialchars($skill['level']); ?>
                                </span>

                            </div>


                            <div class="flex items-center justify-between mt-3 text-xs text-slate-500">

                                <span>
                                    <?php echo (int)$skill['swaps_count']; ?> swaps
                                </span>

                                <?php if ((int)$skill['is_verified'] === 1): ?>

                                    <span class="text-emerald-600 font-semibold">
                                        <i class="fa-solid fa-circle-check mr-1"></i>
                                        Verified
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="text-sm text-slate-500">
                    No teaching skills added yet.
                </p>

            <?php endif; ?>

        </div>


        <!-- =================================================
             SKILLS I WANT TO LEARN
        ================================================== -->

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">

            <div class="flex items-center justify-between mb-5">

                <h2 class="font-bold text-slate-900">
                    <i class="fa-solid fa-graduation-cap text-emerald-600 mr-2"></i>
                    Skills I Want to Learn
                </h2>

                <span class="text-xs bg-slate-100 text-slate-700 px-3 py-1 rounded-full font-semibold">
                    <?php echo count($learns); ?>
                </span>

            </div>


            <?php if (count($learns) > 0): ?>

                <div class="space-y-3">

                    <?php foreach ($learns as $skill): ?>

                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">

                            <div class="flex items-center justify-between gap-3">

                                <div>

                                    <h3 class="font-semibold text-slate-900">
                                        <?php echo htmlspecialchars($skill['skill_name']); ?>
                                    </h3>

                                    <p class="text-xs text-slate-500 mt-1">
                                        <?php echo htmlspecialchars($skill['skill_type']); ?>
                                    </p>

                                </div>


                                <span class="text-xs bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-lg font-semibold">
                                    <?php echo htmlspecialchars($skill['level']); ?>
                                </span>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="text-sm text-slate-500">
                    No learning skills added yet.
                </p>

            <?php endif; ?>

        </div>

    </div>


    <!-- =====================================================
         SKILL MATCHING
    ====================================================== -->

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mt-6">

        <h2 class="font-bold text-slate-900 mb-2">
            <i class="fa-solid fa-right-left text-blue-600 mr-2"></i>
            Skill Exchange
        </h2>

        <p class="text-sm text-slate-500 mb-5">
            See what this user teaches and wants to learn.
        </p>


        <div class="grid md:grid-cols-2 gap-4">

            <div class="p-4 bg-blue-50 rounded-xl">

                <p class="text-xs font-bold text-blue-600 mb-2">
                    THEY TEACH
                </p>

                <div class="flex flex-wrap gap-2">

                    <?php foreach ($teaches as $skill): ?>

                        <span class="bg-white text-blue-700 px-3 py-1.5 rounded-lg text-xs font-semibold">
                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                        </span>

                    <?php endforeach; ?>

                </div>

            </div>


            <div class="p-4 bg-emerald-50 rounded-xl">

                <p class="text-xs font-bold text-emerald-600 mb-2">
                    THEY WANT TO LEARN
                </p>

                <div class="flex flex-wrap gap-2">

                    <?php foreach ($learns as $skill): ?>

                        <span class="bg-white text-emerald-700 px-3 py-1.5 rounded-lg text-xs font-semibold">
                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                        </span>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </div>


</div>


<!-- =====================================================
     REQUEST MODAL
====================================================== -->

<?php if ($current_user_id != $profile_id): ?>

<div
    id="requestModal"
    class="hidden fixed inset-0 bg-black/50 z-[100] flex items-center justify-center px-4"
>

    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6">

        <div class="flex items-center justify-between mb-5">

            <h2 class="text-lg font-bold text-slate-900">
                Send Skill Swap Request
            </h2>

            <button
                type="button"
                onclick="document.getElementById('requestModal').classList.add('hidden')"
                class="text-slate-400 hover:text-slate-700"
            >
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>

        </div>


        <form method="POST">

            <!-- What I Offer -->

          <!-- What can you Teach? -->
<div>
    <label class="block text-sm font-semibold text-slate-700 mb-2">
        What can you teach?
    </label>

    <select
        name="teach_skill_id"
        id="teachSkill"
        class="w-full px-4 py-2.5 border border-slate-200 rounded-xl"
        onchange="toggleCustomSkill('teach')"
        required
    >
        <option value="">Select a skill</option>

        <?php while ($skill = mysqli_fetch_assoc($skills_result)): ?>
            <option value="<?php echo $skill['id']; ?>">
                <?php echo htmlspecialchars($skill['name']); ?>
            </option>
        <?php endwhile; ?>

        <option value="other">Other</option>
    </select>

    <input
        type="text"
        name="custom_teach_skill"
        id="customTeachSkill"
        placeholder="Write your skill..."
        class="hidden w-full mt-3 px-4 py-2.5 border border-slate-200 rounded-xl"
    >
</div>


<!-- What can you Learn? -->
<div class="mt-5">
    <label class="block text-sm font-semibold text-slate-700 mb-2">
        What do you want to learn?
    </label>

    <select
        name="learn_skill_id"
        id="learnSkill"
        class="w-full px-4 py-2.5 border border-slate-200 rounded-xl"
        onchange="toggleCustomSkill('learn')"
        required
    >
        <option value="">Select a skill</option>

        <?php
        $learn_skills_result = mysqli_query(
            $conn,
            "SELECT id, name FROM skills ORDER BY name ASC"
        );

        while ($skill = mysqli_fetch_assoc($learn_skills_result)):
        ?>
            <option value="<?php echo $skill['id']; ?>">
                <?php echo htmlspecialchars($skill['name']); ?>
            </option>
        <?php endwhile; ?>

        <option value="other">Other</option>
    </select>

    <input
        type="text"
        name="custom_learn_skill"
        id="customLearnSkill"
        placeholder="Write what you want to learn..."
        class="hidden w-full mt-3 px-4 py-2.5 border border-slate-200 rounded-xl"
    >
</div>


<!-- Message -->
<div class="mt-5">
    <label class="block text-sm font-semibold text-slate-700 mb-2">
        Message
    </label>

    <textarea
        name="message"
        rows="4"
        placeholder="Write a message..."
        class="w-full px-4 py-2.5 border border-slate-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"
        required
    ></textarea>
</div>


<!-- SEND REQUEST BUTTON -->
<div class="mt-6">
    <button
        type="submit"
        name="send_request"
        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl transition flex items-center justify-center gap-2"
    >
        <i class="fa-solid fa-paper-plane"></i>
        Send Skill Request
    </button>
</div>
        </form>

    </div>

</div>
<script>
function toggleCustomSkill(type) {

    if (type === 'teach') {

        const select = document.getElementById('teachSkill');
        const input = document.getElementById('customTeachSkill');

        if (select.value === 'other') {
            input.classList.remove('hidden');
            input.required = true;
            input.focus();
        } else {
            input.classList.add('hidden');
            input.required = false;
            input.value = '';
        }
    }


    if (type === 'learn') {

        const select = document.getElementById('learnSkill');
        const input = document.getElementById('customLearnSkill');

        if (select.value === 'other') {
            input.classList.remove('hidden');
            input.required = true;
            input.focus();
        } else {
            input.classList.add('hidden');
            input.required = false;
            input.value = '';
        }
    }

}
</script>

<?php endif; ?>


<?php include("includes/footer.php"); ?>