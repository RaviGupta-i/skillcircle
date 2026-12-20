<?php

// =====================================================
// REGISTER PAGE
// =====================================================

include("includes/db.php");
include("includes/functions.php");


// =====================================================
// VARIABLES
// =====================================================

$error = "";
$success = "";


// =====================================================
// FORM SUBMISSION
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // -------------------------------------------------
    // Get form values safely
    // -------------------------------------------------

    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $username  = sanitize_input($_POST['username'] ?? '');
    $email     = sanitize_input($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';


    // -------------------------------------------------
    // Register user
    // -------------------------------------------------

    $result = register_user(
        $full_name,
        $username,
        $email,
        $password
    );


    // -------------------------------------------------
    // Registration successful
    // -------------------------------------------------

    if ($result['success'] === true) {

        $success = "Registration successful! You can now log in.";

    }

    // -------------------------------------------------
    // Registration failed
    // -------------------------------------------------

    else {

        $error = $result['error'];
    }
}


// =====================================================
// HEADER
// =====================================================

include("includes/header.php");

?>



<!-- =====================================================
     REGISTER CONTAINER
====================================================== -->

<div class="max-w-4xl mx-auto px-4 py-12">

    <div
        class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden grid md:grid-cols-2"
    >


        <!-- =================================================
             LEFT SIDE - FORM
        ================================================== -->

        <div class="p-8">

            <!-- Title -->

            <h1 class="text-2xl font-bold text-slate-900 mb-1">
                Join the SkillSwap Community!
            </h1>


            <p class="text-sm text-slate-500 mb-6">
                Create your account and start swapping skills.
            </p>



            <!-- =================================================
                 ERROR MESSAGE
            ================================================== -->

            <?php if (!empty($error)): ?>

                <div
                    class="bg-red-50 text-red-600 text-xs font-semibold p-3 rounded-xl mb-4 border border-red-100"
                >

                    <i class="fa-solid fa-circle-exclamation mr-1"></i>

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>



            <!-- =================================================
                 SUCCESS MESSAGE
            ================================================== -->

            <?php if (!empty($success)): ?>

                <div
                    class="bg-emerald-50 text-emerald-700 text-xs font-semibold p-3 rounded-xl mb-4 border border-emerald-100"
                >

                    <i class="fa-solid fa-circle-check mr-1"></i>

                    <?php echo htmlspecialchars($success); ?>

                    <a
                        href="login.php"
                        class="underline font-bold ml-1"
                    >
                        Log in here
                    </a>

                </div>

            <?php endif; ?>



            <!-- =================================================
                 REGISTER FORM
            ================================================== -->

            <form
                method="POST"
                action="register.php"
                class="space-y-4"
            >


                <!-- =================================================
                     FULL NAME
                ================================================== -->

                <div>

                    <label
                        class="block text-xs font-bold text-slate-700 mb-1"
                    >
                        Full Name
                    </label>

                    <input
                        type="text"
                        name="full_name"
                        required
                        maxlength="100"
                        value="<?php
                            echo htmlspecialchars(
                                $_POST['full_name'] ?? ''
                            );
                        ?>"
                        placeholder="Full Name"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >

                </div>



                <!-- =================================================
                     USERNAME
                ================================================== -->

                <div>

                    <label
                        class="block text-xs font-bold text-slate-700 mb-1"
                    >
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        required
                        maxlength="50"
                        value="<?php
                            echo htmlspecialchars(
                                $_POST['username'] ?? ''
                            );
                        ?>"
                        placeholder="Username"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >

                </div>



                <!-- =================================================
                     EMAIL
                ================================================== -->

                <div>

                    <label
                        class="block text-xs font-bold text-slate-700 mb-1"
                    >
                        Email Address
                    </label>

                    <input
                        type="email"
                        name="email"
                        required
                        maxlength="100"
                        value="<?php
                            echo htmlspecialchars(
                                $_POST['email'] ?? ''
                            );
                        ?>"
                        placeholder="Email Address"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >

                </div>



                <!-- =================================================
                     PASSWORD
                ================================================== -->

                <div>

                    <label
                        class="block text-xs font-bold text-slate-700 mb-1"
                    >
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        required
                        minlength="4"
                        placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >

                </div>



                <!-- =================================================
                     REGISTER BUTTON
                ================================================== -->

                <button
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl text-sm shadow-md transition"
                >

                    <i class="fa-solid fa-user-plus mr-1"></i>

                    Register

                </button>


            </form>



            <!-- =================================================
                 LOGIN LINK
            ================================================== -->

            <p class="text-center text-xs text-slate-500 mt-6">

                Already have an account?

                <a
                    href="login.php"
                    class="text-blue-600 font-bold hover:underline"
                >
                    Log In Here
                </a>

            </p>

        </div>



        <!-- =================================================
             RIGHT SIDE
        ================================================== -->

        <div
            class="p-8 bg-slate-100 flex flex-col justify-center space-y-6 hidden md:flex"
        >


            <!-- Feature 1 -->

            <div class="flex items-start gap-3">

                <div
                    class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm"
                >
                    1
                </div>

                <div>

                    <h3 class="font-bold text-slate-900 text-sm">
                        Unlock Unlimited Swaps
                    </h3>

                    <p class="text-xs text-slate-500">
                        Connect with expert mentors and enthusiastic learners.
                    </p>

                </div>

            </div>



            <!-- Feature 2 -->

            <div class="flex items-start gap-3">

                <div
                    class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-sm"
                >
                    2
                </div>

                <div>

                    <h3 class="font-bold text-slate-900 text-sm">
                        Get Certified
                    </h3>

                    <p class="text-xs text-slate-500">
                        Showcase verified badges for taught skills.
                    </p>

                </div>

            </div>



            <!-- Feature 3 -->

            <div class="flex items-start gap-3">

                <div
                    class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-sm"
                >
                    3
                </div>

                <div>

                    <h3 class="font-bold text-slate-900 text-sm">
                        AI Matching
                    </h3>

                    <p class="text-xs text-slate-500">
                        Get intelligent recommendations based on your profile.
                    </p>

                </div>

            </div>


        </div>

    </div>

</div>



<?php

// =====================================================
// FOOTER
// =====================================================

include("includes/footer.php");

?>