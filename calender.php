<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Calendar</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f2f4f7;
        }

        .calendar {
            width: 420px;
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }

        .calendar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .calendar-header h2 {
            font-size: 22px;
            color: #222;
        }

        button {
            border: none;
            background: #2563eb;
            color: white;
            width: 38px;
            height: 38px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .weekdays,
        .days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 7px;
        }

        .weekdays div {
            text-align: center;
            font-weight: bold;
            color: #777;
            font-size: 14px;
            padding-bottom: 10px;
        }

        .days div {
            height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
        }

        .days div:hover {
            background: #e8efff;
        }

        .today {
            background: #2563eb !important;
            color: white;
            font-weight: bold;
        }

        .selected {
            outline: 2px solid #2563eb;
        }

        .other-month {
            color: #bbb;
        }

        .today-btn {
            width: 100%;
            margin-top: 20px;
            height: 42px;
            border-radius: 8px;
            font-size: 15px;
        }

        @media (max-width: 500px) {
            .calendar {
                width: 95%;
                padding: 18px;
            }

            .days div {
                height: 40px;
            }
        }
    </style>
</head>

<body>

<div class="calendar">

    <div class="calendar-header">
        <button id="prev">‹</button>

        <h2 id="monthYear"></h2>

        <button id="next">›</button>
    </div>

    <div class="weekdays">
        <div>Sun</div>
        <div>Sun</div>
        <div>Sun</div>
        <div>Sun</div>
        <div>Sun</div>
        <div>Sun</div>
        <div>Sun</div>
    </div>

    <div class="days" id="days"></div>

    <button class="today-btn" id="todayBtn">
        Today
    </button>

</div>

<script>

    const monthYear = document.getElementById("monthYear");
    const daysContainer = document.getElementById("days");

    const prevBtn = document.getElementById("prev");
    const nextBtn = document.getElementById("next");
    const todayBtn = document.getElementById("todayBtn");

    let currentDate = new Date();

    function renderCalendar() {

        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        const firstDay = new Date(year, month, 1).getDay();
        const lastDate = new Date(year, month + 1, 0).getDate();

        const previousLastDate = new Date(year, month, 0).getDate();

        const monthNames = [
            "January",
            "February",
            "March",
            "April",
            "May",
            "June",
            "July",
            "August",
            "September",
            "October",
            "November",
            "December"
        ];

        monthYear.innerText =
            monthNames[month] + " " + year;

        daysContainer.innerHTML = "";

        // Previous month dates
        for (let i = firstDay - 1; i >= 0; i--) {

            const day = document.createElement("div");

            day.innerText = previousLastDate - i;

            day.classList.add("other-month");

            daysContainer.appendChild(day);
        }

        // Current month dates
        for (let i = 1; i <= lastDate; i++) {

            const day = document.createElement("div");

            day.innerText = i;

            const today = new Date();

            if (
                i === today.getDate() &&
                month === today.getMonth() &&
                year === today.getFullYear()
            ) {
                day.classList.add("today");
            }

            day.addEventListener("click", function () {

                document
                    .querySelectorAll(".days div")
                    .forEach(d => d.classList.remove("selected"));

                day.classList.add("selected");

                console.log(
                    `${year}-${month + 1}-${i}`
                );

            });

            daysContainer.appendChild(day);
        }

        // Next month dates
        const totalCells =
            firstDay + lastDate;

        const remaining =
            totalCells % 7 === 0
                ? 0
                : 7 - (totalCells % 7);

        for (let i = 1; i <= remaining; i++) {

            const day = document.createElement("div");

            day.innerText = i;

            day.classList.add("other-month");

            daysContainer.appendChild(day);
        }
    }

    // Previous month
    prevBtn.addEventListener("click", function () {

        currentDate.setMonth(
            currentDate.getMonth() - 1
        );

        renderCalendar();
    });

    // Next month
    nextBtn.addEventListener("click", function () {

        currentDate.setMonth(
            currentDate.getMonth() + 1
        );

        renderCalendar();
    });

    // Today
    todayBtn.addEventListener("click", function () {

        currentDate = new Date();

        renderCalendar();
    });

    renderCalendar();

</script>

</body>
</html>