{`<?php

include("includes/db.php");
include("includes/auth.php");
include("includes/functions.php");
include("includes/header.php");

check_login();

$user_id = (int) $_SESSION['user_id'];


// ==========================================
// ADD SCHEDULE
// ==========================================

if (isset($_POST['add_schedule'])) {

    $day = $_POST['day_of_week'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];
    $available = isset($_POST['is_available']) ? 1 : 0;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO schedules
        (user_id, day_of_week, start_time, end_time, is_available)
        VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "isssi",
        $user_id,
        $day,
        $start,
        $end,
        $available
    );

    mysqli_stmt_execute($stmt);

    header("Location: schedule.php");
    exit();
}


// ==========================================
// DELETE SCHEDULE
// ==========================================

if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    mysqli_query(
        $conn,
        "DELETE FROM schedules
         WHERE id = $id
         AND user_id = $user_id"
    );

    header("Location: schedule.php");
    exit();
}


// ==========================================
// FETCH SCHEDULE
// ==========================================

$query = "
    SELECT *
    FROM schedules
    WHERE user_id = $user_id
    ORDER BY FIELD(
        day_of_week,
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday'
    )
";

$result = mysqli_query($conn, $query);

?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <div class="flex flex-col lg:flex-row gap-8">


        <!-- SIDEBAR -->

        <div class="w-full lg:w-56 flex-shrink-0">

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow space-y-1">

                <a href="profile.php"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm">
                    <i class="fa-solid fa-user"></i>
                    My Profile
                </a>

                <a href="skills.php"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-50 text-sm">
                    <i class="fa-solid fa-graduation-cap"></i>
                    My Skills
                </a>

                <a href="schedule.php"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl bg-blue-50 text-blue-700 font-semibold text-sm">
                    <i class="fa-solid fa-calendar"></i>
                    Schedule
                </a>

                <a href="logout.php"
                   class="flex items-center gap-3 px-3 py-2 rounded-xl text-red-600 hover:bg-red-50 text-sm">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </div>

        </div>


        <!-- MAIN -->

        <div class="flex-grow">


            <div class="flex items-center justify-between mb-6">

                <div>

                    <h1 class="text-2xl font-bold text-slate-900">
                        My Schedule
                    </h1>

                    <p class="text-sm text-slate-500 mt-1">
                        Manage your weekly availability.
                    </p>

                </div>

            </div>


            <!-- ADD SCHEDULE -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow mb-6">

                <h2 class="font-bold text-slate-900 mb-4">
                    Add Availability
                </h2>

                <form method="POST"
                      class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">

                    <div>

                        <label class="text-xs font-semibold text-slate-600">
                            Day
                        </label>

                        <select name="day_of_week"
                                class="w-full mt-1 border border-slate-200 rounded-lg px-3 py-2">

                            <option>Monday</option>
                            <option>Tuesday</option>
                            <option>Wednesday</option>
                            <option>Thursday</option>
                            <option>Friday</option>
                            <option>Saturday</option>
                            <option>Sunday</option>

                        </select>

                    </div>


                    <div>

                        <label class="text-xs font-semibold text-slate-600">
                            Start Time
                        </label>

                        <input type="time"
                               name="start_time"
                               required
                               class="w-full mt-1 border border-slate-200 rounded-lg px-3 py-2">

                    </div>


                    <div>

                        <label class="text-xs font-semibold text-slate-600">
                            End Time
                        </label>

                        <input type="time"
                               name="end_time"
                               required
                               class="w-full mt-1 border border-slate-200 rounded-lg px-3 py-2">

                    </div>


                    <div class="flex items-center gap-2 py-2">

                        <input type="checkbox"
                               name="is_available"
                               checked>

                        <span class="text-sm">
                            Available
                        </span>

                    </div>


                    <button type="submit"
                            name="add_schedule"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">

                        Save

                    </button>

                </form>

            </div>


            <!-- SCHEDULE LIST -->

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow">

                <h2 class="font-bold text-slate-900 mb-4">
                    Weekly Schedule
                </h2>


                <?php if (mysqli_num_rows($result) > 0): ?>

                    <div class="space-y-3">

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-slate-50 rounded-xl border border-slate-100">

                                <div>

                                    <h3 class="font-bold text-slate-900">
                                        <?php echo htmlspecialchars($row['day_of_week']); ?>
                                    </h3>

                                    <p class="text-sm text-slate-600">

                                        <?php
                                        echo date(
                                            "h:i A",
                                            strtotime($row['start_time'])
                                        );
                                        ?>

                                        -

                                        <?php
                                        echo date(
                                            "h:i A",
                                            strtotime($row['end_time'])
                                        );
                                        ?>

                                    </p>

                                </div>


                                <div class="flex items-center gap-3">

                                    <?php if ($row['is_available']): ?>

                                        <span class="text-xs bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full font-semibold">
                                            Available
                                        </span>

                                    <?php else: ?>

                                        <span class="text-xs bg-red-50 text-red-700 px-3 py-1 rounded-full font-semibold">
                                            Unavailable
                                        </span>

                                    <?php endif; ?>


                                    <a href="schedule.php?delete=<?php echo $row['id']; ?>"
                                       onclick="return confirm('Delete this schedule?')"
                                       class="text-red-600 hover:text-red-800">

                                        <i class="fa-solid fa-trash"></i>

                                    </a>

                                </div>

                            </div>

                        <?php endwhile; ?>

                    </div>

                <?php else: ?>

                    <div class="text-center py-8 text-slate-500">

                        <i class="fa-solid fa-calendar-days text-3xl text-slate-300 mb-3"></i>

                        <p class="text-sm">
                            No schedule added yet.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<?php include("includes/footer.php"); ?>`}