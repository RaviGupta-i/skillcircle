<?php

include("includes/db.php");
include("includes/functions.php");
include("includes/header.php");


// =====================================================
// SEARCH
// =====================================================

$skill_search = isset($_GET['skill'])
    ? trim($_GET['skill'])
    : '';


// =====================================================
// FETCH USERS + SKILLS
// =====================================================

$query = "
    SELECT
        u.*,
        GROUP_CONCAT(
            DISTINCT s.name
            SEPARATOR ', '
        ) AS skills

    FROM users u

    LEFT JOIN user_skills us
        ON u.id = us.user_id

    LEFT JOIN skills s
        ON us.skill_id = s.id

    WHERE u.role != 'admin'
";


// =====================================================
// SEARCH BY NAME OR SKILL
// =====================================================

if ($skill_search !== '') {

    $safe_skill = mysqli_real_escape_string(
        $conn,
        $skill_search
    );

    $query .= "
        AND
        (
            u.full_name LIKE '%$safe_skill%'

            OR EXISTS
            (
                SELECT 1

                FROM user_skills us2

                INNER JOIN skills s2
                    ON us2.skill_id = s2.id

                WHERE us2.user_id = u.id

                AND s2.name LIKE '%$safe_skill%'
            )
        )
    ";
}


// =====================================================
// GROUP + ORDER
// =====================================================

$query .= "
    GROUP BY u.id
    ORDER BY u.id DESC
";


// =====================================================
// RUN QUERY
// =====================================================

$result = mysqli_query($conn, $query);


// =====================================================
// DATABASE ERROR
// =====================================================

if (!$result) {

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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Browse SkillSwappers</title>

</head>


<body class="bg-slate-50">


<!-- =====================================================
     SEARCH FORM
===================================================== -->

<form
    method="GET"
    action="browse.php"
>


    <!-- =================================================
         MAIN CONTAINER
    ================================================== -->

    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8"
    >


        <!-- =================================================
             SIDEBAR + MAIN CONTENT
        ================================================== -->

        <div
            class="flex flex-col lg:flex-row gap-8 items-start"
        >


            <!-- =================================================
                 SIDEBAR
            ================================================== -->

            <div
                class="w-full lg:w-64 flex-shrink-0"
            >

                <div
                    class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-6"
                >


                    <!-- =========================================
                         SEARCH BY SKILL & NAME
                    ========================================== -->

                    <div>

                        <h3
                            class="font-bold text-slate-900 mb-3 text-sm"
                        >
                            Search by Skill & Name
                        </h3>


                        <div class="relative">

                            <input
                                type="text"
                                id="skillSearch"
                                name="skill"
                                value="<?php echo htmlspecialchars($skill_search); ?>"
                                placeholder="Search by Skill or Name..."
                                autocomplete="off"
                                class="w-full px-3 py-2 pr-10 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >


                            <!-- Search Button -->

                            <button
                                type="submit"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-blue-600 hover:text-blue-800"
                                title="Search"
                            >

                                <i class="fa-solid fa-search"></i>

                            </button>


                            <!-- Clear Button -->

                            <button
                                type="button"
                                id="clearSkillSearch"
                                class="hidden absolute right-9 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                                title="Clear Search"
                            >

                                <i class="fa-solid fa-xmark"></i>

                            </button>

                        </div>


                        <p
                            id="searchResultText"
                            class="text-xs text-slate-500 mt-2"
                        ></p>

                    </div>



                    <!-- =========================================
                         SORT BY
                    ========================================== -->

                    <div>

                        <h3
                            class="font-bold text-slate-900 mb-3 text-sm"
                        >
                            Sort By
                        </h3>


                        <select
                            id="sortSelect"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 focus:outline-none"
                        >

                            <option value="newest">
                                Newest
                            </option>

                            <option value="top_rated">
                                Top Rated
                            </option>

                            <option value="near_me">
                                Near Me
                            </option>

                        </select>

                    </div>



                    <!-- =========================================
                         FILTERS
                    ========================================== -->

                    <div>

                        <h3
                            class="font-bold text-slate-900 mb-3 text-sm"
                        >
                            Filters
                        </h3>


                        <div
                            class="space-y-2 text-sm text-slate-600"
                        >


                            <label
                                class="flex items-center gap-2 cursor-pointer"
                            >

                                <input
                                    type="checkbox"
                                    class="filter-checkbox rounded text-blue-600"
                                    value="hard"
                                >

                                Hard Skills

                            </label>


                            <label
                                class="flex items-center gap-2 cursor-pointer"
                            >

                                <input
                                    type="checkbox"
                                    class="filter-checkbox rounded text-blue-600"
                                    value="soft"
                                >

                                Soft Skills

                            </label>


                            <label
                                class="flex items-center gap-2 cursor-pointer"
                            >

                                <input
                                    type="checkbox"
                                    class="filter-checkbox rounded text-blue-600"
                                    value="language"
                                >

                                Languages

                            </label>


                            <label
                                class="flex items-center gap-2 cursor-pointer"
                            >

                                <input
                                    type="checkbox"
                                    class="filter-checkbox rounded text-blue-600"
                                    value="top-rated"
                                >

                                Top Rated Only

                            </label>


                        </div>

                    </div>



                    <!-- =========================================
                         SKILLS TAG CLOUD
                    ========================================== -->

                    <div>

                        <h3
                            class="font-bold text-slate-900 mb-3 text-sm"
                        >
                            Skills Tag Cloud
                        </h3>


                        <div
                            class="flex flex-wrap gap-1.5"
                        >


                            <button
                                type="button"
                                class="skill-tag bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-medium cursor-pointer hover:bg-blue-100 hover:text-blue-700"
                                data-skill="Coding"
                            >
                                Coding
                            </button>


                            <button
                                type="button"
                                class="skill-tag bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-medium cursor-pointer hover:bg-blue-100 hover:text-blue-700"
                                data-skill="Design"
                            >
                                Design
                            </button>


                            <button
                                type="button"
                                class="skill-tag bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-medium cursor-pointer hover:bg-blue-100 hover:text-blue-700"
                                data-skill="Music"
                            >
                                Music
                            </button>


                            <button
                                type="button"
                                class="skill-tag bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-medium cursor-pointer hover:bg-blue-100 hover:text-blue-700"
                                data-skill="Cooking"
                            >
                                Cooking
                            </button>


                            <button
                                type="button"
                                class="skill-tag bg-slate-100 text-slate-700 text-xs px-2.5 py-1 rounded-md font-medium cursor-pointer hover:bg-blue-100 hover:text-blue-700"
                                data-skill="Writing"
                            >
                                Writing
                            </button>


                        </div>

                    </div>


                </div>

            </div>



            <!-- =================================================
                 MAIN CONTENT
            ================================================== -->

            <div
                class="flex-grow min-w-0 w-full"
            >


                <!-- =============================================
                     PAGE HEADING
                ============================================== -->

                <div
                    class="flex items-center justify-between mb-6"
                >

                    <h1
                        class="text-2xl font-bold text-slate-900"
                    >
                        Explore SkillSwappers
                    </h1>

                </div>



                <!-- =============================================
                     CATEGORIES
                ============================================== -->

                <!-- =============================================
     CATEGORIES
============================================= -->

<div
    class="flex overflow-x-auto space-x-2 pb-4 mb-6 border-b border-slate-200 scrollbar-none"
    id="categoryTabs"
>

    <button
        type="button"
        class="category-btn active-category px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium whitespace-nowrap"
        data-category="all"
    >
        All Swaps
    </button>

    <button
        type="button"
        class="category-btn px-4 py-2 bg-white text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-lg text-sm font-medium whitespace-nowrap"
        data-category="tech"
    >
        Tech & Coding
    </button>

    <button
        type="button"
        class="category-btn px-4 py-2 bg-white text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-lg text-sm font-medium whitespace-nowrap"
        data-category="design"
    >
        Design & Creative
    </button>

    <button
        type="button"
        class="category-btn px-4 py-2 bg-white text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-lg text-sm font-medium whitespace-nowrap"
        data-category="language"
    >
        Languages
    </button>

    <button
        type="button"
        class="category-btn px-4 py-2 bg-white text-slate-600 hover:bg-slate-100 border border-slate-200 rounded-lg text-sm font-medium whitespace-nowrap"
        data-category="music"
    >
        Music & Performance
    </button>

</div>



                <!-- =============================================
                     SWAPPER CARDS
                ============================================== -->

                <div
                    class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6"
                    id="skillsGrid"
                >


                    <?php if (mysqli_num_rows($result) > 0): ?>


                        <?php while ($user = mysqli_fetch_assoc($result)): ?>


                            <!-- =================================
                                 SKILL CARD
                            ================================== -->

                           <div
    class="skill-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition"
    data-name="<?php echo htmlspecialchars(strtolower($user['full_name'])); ?>"
    data-skills="<?php echo htmlspecialchars(strtolower($user['skills'] ?? '')); ?>"
    data-category="<?php echo htmlspecialchars(strtolower($user['category'] ?? '')); ?>"
>


                                <!-- Profile Image -->

                                <div
                                    class="relative h-44 bg-slate-100"
                                >

                                    <img
                                        src="<?php echo htmlspecialchars(
                                            $user['avatar']
                                            ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb'
                                        ); ?>"
                                        alt="<?php echo htmlspecialchars($user['full_name']); ?>"
                                        class="w-full h-full object-cover"
                                    >


                                    <!-- Rating -->

                                    <span
                                        class="absolute top-3 right-3 bg-white/90 backdrop-blur-xs text-xs font-semibold px-2.5 py-1 rounded-full text-slate-700 shadow-xs"
                                    >

                                        <i
                                            class="fa-solid fa-star text-amber-400 mr-1"
                                        ></i>

                                        <?php
                                        echo htmlspecialchars(
                                            $user['rating'] ?? '0'
                                        );
                                        ?>

                                    </span>

                                </div>



                                <!-- Card Content -->

                                <div class="p-5">


                                    <!-- Name -->

                                    <h3
                                        class="font-bold text-slate-900 text-base mb-1"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            $user['full_name']
                                        );
                                        ?>

                                    </h3>



                                    <!-- Bio -->

                                    <p
                                        class="text-xs text-slate-500 mb-4 line-clamp-2"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            $user['bio']
                                            ?? 'Active SkillSwapper'
                                        );
                                        ?>

                                    </p>



                                    <!-- Skills -->

                                    <div
                                        class="space-y-2 text-xs mb-5"
                                    >


                                        <!-- TEACHES -->

                                        <div
                                            class="flex items-center gap-2"
                                        >

                                            <span
                                                class="font-bold text-slate-400 w-16 flex-shrink-0"
                                            >
                                                TEACHES
                                            </span>


                                            <span
                                                class="bg-blue-50 text-blue-700 px-2.5 py-1 rounded-md font-medium"
                                            >

                                                <?php
                                                echo htmlspecialchars(
                                                    $user['skills']
                                                    ?? 'No skill added'
                                                );
                                                ?>

                                            </span>

                                        </div>



                                        <!-- LEARNS -->

                                        <div
                                            class="flex items-center gap-2"
                                        >

                                            <span
                                                class="font-bold text-slate-400 w-16 flex-shrink-0"
                                            >
                                                LEARNS
                                            </span>


                                            <span
                                                class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md font-medium"
                                            >
                                                UX Design
                                            </span>

                                        </div>


                                    </div>



                                    <!-- View Profile -->

                                    <a href="view-profile.php?id=<?php echo (int)$user['id']; ?>"
                                       class="block text-center w-full bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 font-medium py-2 rounded-xl text-sm transition">
                                       View Full Profile
                                    </a>


                                </div>


                            </div>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <!-- =================================
                             NO RESULTS
                        ================================== -->

                        <div
                            class="col-span-full text-center py-12"
                            id="noResults"
                        >

                            <div
                                class="text-slate-400 text-4xl mb-3"
                            >

                                <i
                                    class="fa-solid fa-magnifying-glass"
                                ></i>

                            </div>


                            <h3
                                class="font-bold text-slate-700 text-lg"
                            >
                                No SkillSwappers Found
                            </h3>


                            <p
                                class="text-sm text-slate-500 mt-1"
                            >
                                Try searching for another skill or name.
                            </p>

                        </div>


                    <?php endif; ?>


                </div>


                <!-- JS no result message -->

                <div
                    id="jsNoResults"
                    class="hidden text-center py-12"
                >

                    <div
                        class="text-slate-400 text-4xl mb-3"
                    >

                        <i
                            class="fa-solid fa-magnifying-glass"
                        ></i>

                    </div>


                    <h3
                        class="font-bold text-slate-700 text-lg"
                    >
                        No SkillSwappers Found
                    </h3>


                    <p
                        class="text-sm text-slate-500 mt-1"
                    >
                        Try searching for another skill or name.
                    </p>

                </div>


            </div>

            <!-- END MAIN CONTENT -->


        </div>

        <!-- END SIDEBAR + MAIN -->

    </div>

    <!-- END CONTAINER -->


</form>



<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>

document.addEventListener(
    "DOMContentLoaded",

    function () {
// =============================================
// CATEGORY FILTER
// =============================================

const categoryButtons =
    document.querySelectorAll(".category-btn");

categoryButtons.forEach(function(button) {

    button.addEventListener("click", function() {

        const selectedCategory =
            this.dataset.category.toLowerCase();

        // Remove active style from all buttons
        categoryButtons.forEach(function(btn) {

            btn.classList.remove(
                "bg-blue-600",
                "text-white",
                "active-category"
            );

            btn.classList.add(
                "bg-white",
                "text-slate-600"
            );

        });


        // Add active style to clicked button
        this.classList.remove(
            "bg-white",
            "text-slate-600"
        );

        this.classList.add(
            "bg-blue-600",
            "text-white",
            "active-category"
        );


        let visibleCards = 0;


        cards.forEach(function(card) {

            const cardCategory =
                (
                    card.dataset.category || ""
                ).toLowerCase();

            const cardSkills =
                (
                    card.dataset.skills || ""
                ).toLowerCase();


            // All Swaps
            if (selectedCategory === "all") {

                card.style.display = "";

                visibleCards++;

                return;
            }


            // Tech & Coding
            if (selectedCategory === "tech") {

                if (
                    cardCategory.includes("tech") ||
                    cardCategory.includes("coding") ||
                    cardSkills.includes("python") ||
                    cardSkills.includes("programming") ||
                    cardSkills.includes("coding") ||
                    cardSkills.includes("php") ||
                    cardSkills.includes("javascript") ||
                    cardSkills.includes("html") ||
                    cardSkills.includes("css")
                ) {

                    card.style.display = "";

                    visibleCards++;

                } else {

                    card.style.display = "none";

                }

                return;
            }


            // Design
            if (selectedCategory === "design") {

                if (
                    cardCategory.includes("design") ||
                    cardSkills.includes("design") ||
                    cardSkills.includes("ui") ||
                    cardSkills.includes("ux") ||
                    cardSkills.includes("graphic") ||
                    cardSkills.includes("photoshop")
                ) {

                    card.style.display = "";

                    visibleCards++;

                } else {

                    card.style.display = "none";

                }

                return;
            }


            // Languages
            if (selectedCategory === "language") {

                if (
                    cardCategory.includes("language") ||
                    cardSkills.includes("language") ||
                    cardSkills.includes("english") ||
                    cardSkills.includes("hindi") ||
                    cardSkills.includes("spanish") ||
                    cardSkills.includes("french")
                ) {

                    card.style.display = "";

                    visibleCards++;

                } else {

                    card.style.display = "none";

                }

                return;
            }


            // Music
            if (selectedCategory === "music") {

                if (
                    cardCategory.includes("music") ||
                    cardSkills.includes("music") ||
                    cardSkills.includes("singing") ||
                    cardSkills.includes("guitar") ||
                    cardSkills.includes("piano") ||
                    cardSkills.includes("dance")
                ) {

                    card.style.display = "";

                    visibleCards++;

                } else {

                    card.style.display = "none";

                }

                return;
            }

        });


        // Result text

        if (resultText) {

            if (selectedCategory === "all") {

                resultText.textContent = "";

            } else {

                resultText.textContent =
                    visibleCards +
                    " profile(s) found";

            }

        }


        // No result message

        if (jsNoResults) {

            if (visibleCards === 0) {

                jsNoResults.classList.remove(
                    "hidden"
                );

            } else {

                jsNoResults.classList.add(
                    "hidden"
                );

            }

        }

    });

});

        // =============================================
        // ELEMENTS
        // =============================================

        const searchInput =
            document.getElementById("skillSearch");

        const clearButton =
            document.getElementById("clearSkillSearch");

        const resultText =
            document.getElementById("searchResultText");

        const cards =
            document.querySelectorAll(".skill-card");

        const jsNoResults =
            document.getElementById("jsNoResults");



        // =============================================
        // LIVE SEARCH
        // =============================================

        function filterSkills() {


            const searchValue =
                searchInput.value
                    .trim()
                    .toLowerCase();


            let visibleCards = 0;


            cards.forEach(
                function (card) {


                    const name =
                        card.dataset.name || "";


                    const skills =
                        card.dataset.skills || "";


                    const cardText =
                        (
                            name +
                            " " +
                            skills
                        ).toLowerCase();


                    if (
                        searchValue === "" ||
                        cardText.includes(searchValue)
                    ) {

                        card.style.display = "";

                        visibleCards++;

                    }
                    else {

                        card.style.display = "none";

                    }

                }
            );



            // =========================================
            // CLEAR BUTTON
            // =========================================

            if (searchValue !== "") {

                clearButton.classList.remove(
                    "hidden"
                );

            }
            else {

                clearButton.classList.add(
                    "hidden"
                );

            }



            // =========================================
            // RESULT TEXT
            // =========================================

            if (searchValue === "") {

                resultText.textContent = "";

            }
            else if (visibleCards === 0) {

                resultText.textContent =
                    "No skill or name found.";

            }
            else {

                resultText.textContent =
                    visibleCards +
                    " profile(s) found";

            }



            // =========================================
            // NO RESULTS
            // =========================================

            if (
                visibleCards === 0 &&
                cards.length > 0
            ) {

                jsNoResults.classList.remove(
                    "hidden"
                );

            }
            else {

                jsNoResults.classList.add(
                    "hidden"
                );

            }

        }



        // =============================================
        // LIVE INPUT
        // =============================================

        searchInput.addEventListener(
            "input",
            filterSkills
        );



        // =============================================
        // CLEAR SEARCH
        // =============================================

        clearButton.addEventListener(
            "click",
            function () {


                searchInput.value = "";


                filterSkills();


                searchInput.focus();

            }
        );



        // =============================================
        // SKILL TAG CLOUD
        // =============================================

        const skillTags =
            document.querySelectorAll(
                ".skill-tag"
            );


        skillTags.forEach(
            function (tag) {


                tag.addEventListener(
                    "click",
                    function () {


                        const skill =
                            this.dataset.skill;


                        searchInput.value =
                            skill;


                        filterSkills();


                        searchInput.focus();

                    }
                );

            }
        );



        // =============================================
        // INITIAL SEARCH
        // =============================================

        if (
            searchInput.value.trim() !== ""
        ) {

            filterSkills();

        }


    }
);

</script>


<?php

include("includes/footer.php");

?>