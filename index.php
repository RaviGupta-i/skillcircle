<?php
include("includes/db.php");
include("includes/functions.php");
include("includes/header.php");
?>

<!-- Hero Section -->
<section class="bg-gradient-to-b from-blue-50/60 to-white py-16 border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-12 items-center">
        <div>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 leading-tight tracking-tight mb-4">
                Exchange Skills, <br><span class="text-blue-600">Unlock Your Potential.</span>
            </h1>
            <p class="text-lg text-slate-600 mb-8 max-w-lg">
                The platform where your skills are your currency. Learn what you need, teach what you love with passionate community members.
            </p>
            <div class="flex flex-wrap gap-4">
                <a href="register.php" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-xl shadow-md transition">
                    Start Swapping Today!
                </a>
                <a href="browse.php" class="bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold px-6 py-3 rounded-xl shadow-xs transition">
                    Browse Skills
                </a>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-xl border border-slate-200/80">
            <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100">
                <div class="w-3 h-3 rounded-full bg-red-400"></div>
                <div class="w-3 h-3 rounded-full bg-amber-400"></div>
                <div class="w-3 h-3 rounded-full bg-emerald-400"></div>
                <span class="text-xs font-mono text-slate-400 ml-2">skillswap.community/demo</span>
            </div>
            <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&q=80&w=800" alt="SkillSwap Community" class="rounded-xl w-full h-64 object-cover">
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-2xl font-bold text-slate-900 mb-2">How It Works</h2>
        <p class="text-slate-500 mb-12">Connect and swap skills in four easy steps</p>
        
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 text-left">
                <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-xl mb-4">1</div>
                <h3 class="font-bold text-slate-900 mb-2">Create Profile</h3>
                <p class="text-sm text-slate-600">Set up your account and describe what you love teaching and what you want to learn.</p>
            </div>
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 text-left">
                <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xl mb-4">2</div>
                <h3 class="font-bold text-slate-900 mb-2">List Your Skills</h3>
                <p class="text-sm text-slate-600">List skills you teach (e.g. Python, Cooking) and skills you want to learn (e.g. UX Design).</p>
            </div>
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 text-left">
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-xl mb-4">3</div>
                <h3 class="font-bold text-slate-900 mb-2">Send Requests</h3>
                <p class="text-sm text-slate-600">Browse community profiles and send 1-on-1 swap proposals in a click.</p>
            </div>
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 text-left">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xl mb-4">4</div>
                <h3 class="font-bold text-slate-900 mb-2">Start Learning</h3>
                <p class="text-sm text-slate-600">Accept swaps, schedule virtual sessions, and grow your expertise together.</p>
            </div>
        </div>
    </div>
</section>

<?php include("includes/footer.php"); ?>
