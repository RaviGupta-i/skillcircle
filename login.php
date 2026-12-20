<?php
include("includes/db.php");
include("includes/functions.php");

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];

    if (login_user($email, $password)) {
        header("Location: index.php");
        exit();
    } else {
        $error = "Invalid email or password";
    }
}

include("includes/header.php");
?>

<?php if (isset($_GET['deleted'])): ?>

<div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
    Your account no longer exists. Please contact the administrator.
</div>

<?php endif; ?>

<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden grid md:grid-cols-2">
        <div class="p-8 bg-slate-100 flex flex-col justify-between hidden md:flex">
            <div>
                <span class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">SkillSwap</span>
                <h2 class="text-2xl font-black text-slate-900 mt-4 leading-snug">SkillSwap: Empowering Community.</h2>
                <p class="text-sm text-slate-600 mt-2">Unlock new skills by sharing your own. Join thousands of active swappers today.</p>
            </div>
            <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&q=80&w=600" class="rounded-2xl object-cover h-48 w-full shadow-md mt-6">
        </div>

        <div class="p-8">
            <h1 class="text-2xl font-bold text-slate-900 mb-1">Welcome Back, Swapper!</h1>
            <p class="text-sm text-slate-500 mb-6">Log in to access your skills dashboard and continue swapping.</p>

            <?php if($error): ?>
                <div class="bg-red-50 text-red-600 text-xs font-semibold p-3 rounded-xl mb-4 border border-red-100">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email or Username</label>
                    <input type="text" name="email" required placeholder="admin@skillswap.com or marias" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-600"><input type="checkbox" class="rounded text-blue-600"> Keep me logged in</label>
                    <a href="#" class="text-blue-600 hover:underline">Forgot Password?</a>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl text-sm shadow-md transition">
                    Log In
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-6">
                Don't have an account? <a href="register.php" class="text-blue-600 font-bold hover:underline">Register Here</a>
            </p>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
