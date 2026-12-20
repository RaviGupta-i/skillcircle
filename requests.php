<?php

include("includes/db.php");
include("includes/functions.php");
include("includes/header.php");



$user_id = (int) $_SESSION['user_id'];

$filter = $_GET['filter'] ?? 'inbox';


// ==========================================
// BASE QUERY
// ==========================================

$query = "
    SELECT
        sr.id,
        sr.sender_id,
        sr.receiver_id,
        sr.offer_skill_id,
        sr.want_skill_id,
        sr.status,
        sr.message,
        sr.phase,
        sr.progress,
        sr.created_at,

        sender.full_name AS sender_name,
        sender.avatar AS sender_avatar,
        sender.rating AS sender_rating,

        receiver.full_name AS receiver_name,
        receiver.avatar AS receiver_avatar,
        receiver.rating AS receiver_rating

    FROM skill_requests sr

    LEFT JOIN users sender
        ON sender.id = sr.sender_id

    LEFT JOIN users receiver
        ON receiver.id = sr.receiver_id

    WHERE (
        sr.sender_id = $user_id
        OR sr.receiver_id = $user_id
    )
";


// ==========================================
// FILTERS
// ==========================================

switch ($filter) {

    case 'incoming':

        $query .= "
            AND sr.receiver_id = $user_id
            AND sr.status = 'pending'
        ";

        break;


    case 'sent':

        $query .= "
            AND sr.sender_id = $user_id
        ";

        break;


    case 'accepted':

        $query .= "
            AND sr.status = 'accepted'
        ";

        break;


    case 'declined':

        $query .= "
            AND sr.status = 'declined'
        ";

        break;


    case 'inbox':
    default:

        // Inbox = all requests
        break;
}


// ==========================================
// ORDER
// ==========================================

$query .= "
    ORDER BY sr.created_at DESC
";


// ==========================================
// EXECUTE QUERY
// ==========================================

$requests_res = mysqli_query($conn, $query);


if (!$requests_res) {

    die(
        "Database Error: " .
        mysqli_error($conn)
    );

}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    

<!-- Sidebar Navigation -->

<div class="w-full lg:w-56 flex-shrink-0">

    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs space-y-1">

        <!-- Inbox -->
        <a
            href="requests.php?filter=inbox"
            class="flex items-center gap-3 px-3 py-2 rounded-xl
            <?php echo ($filter === 'inbox' || $filter === '')
                ? 'bg-blue-50 text-blue-700 font-semibold'
                : 'text-slate-600 hover:bg-slate-50 font-medium'; ?>
            text-sm"
        >
            <i class="fa-solid fa-inbox"></i>
            Inbox
        </a>


        <!-- Incoming -->
        <a
            href="requests.php?filter=incoming"
            class="flex items-center gap-3 px-3 py-2 rounded-xl
            <?php echo ($filter === 'incoming')
                ? 'bg-blue-50 text-blue-700 font-semibold'
                : 'text-slate-600 hover:bg-slate-50 font-medium'; ?>
            text-sm"
        >
            <i class="fa-solid fa-arrow-down-left"></i>
            Incoming
        </a>


        <!-- Sent -->
        <a
            href="requests.php?filter=sent"
            class="flex items-center gap-3 px-3 py-2 rounded-xl
            <?php echo ($filter === 'sent')
                ? 'bg-blue-50 text-blue-700 font-semibold'
                : 'text-slate-600 hover:bg-slate-50 font-medium'; ?>
            text-sm"
        >
            <i class="fa-solid fa-arrow-up-right"></i>
            Sent
        </a>


        <!-- Accepted -->
        <a
            href="requests.php?filter=accepted"
            class="flex items-center gap-3 px-3 py-2 rounded-xl
            <?php echo ($filter === 'accepted')
                ? 'bg-blue-50 text-blue-700 font-semibold'
                : 'text-slate-600 hover:bg-slate-50 font-medium'; ?>
            text-sm"
        >
            <i class="fa-solid fa-check text-emerald-600"></i>
            Accepted
        </a>


        <!-- Declined -->
        <a
            href="requests.php?filter=declined"
            class="flex items-center gap-3 px-3 py-2 rounded-xl
            <?php echo ($filter === 'declined')
                ? 'bg-blue-50 text-blue-700 font-semibold'
                : 'text-slate-600 hover:bg-slate-50 font-medium'; ?>
            text-sm"
        >
            <i class="fa-solid fa-xmark text-red-500"></i>
            Declined
        </a>

    </div>

</div>


</body>
</html>

<?php include("includes/footer.php"); ?>
