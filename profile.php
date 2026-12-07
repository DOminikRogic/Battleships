<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';
startAuthSession();

// Check the session before rendering account details, including on direct visits.
if (!isset($_SESSION['user'])) {
    redirectTo('login.php');
}

$user = $_SESSION['user'];
$memberSince = (new DateTimeImmutable($user['created_at']))->format('j. n. Y.');
?>
<!DOCTYPE html>
<html lang="hr" style="font-size: clamp(12px, 1vw, 40px);">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>

    <style type="text/tailwindcss">
      @font-face {
        font-family: "Milker";
        src: url("fonts/milker/Milker.otf");
      }

      @theme {
        --font-milker: "Milker", sans-serif;
      }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="js/header.js"></script>
  </head>

  <body style="background-image: url(img/background.png); background-size: cover; background-position: center;">
    <site-header></site-header>

    <br>

    <!-- player card -->
    <div class="relative w-11/12 sm:w-3/4 lg:w-1/2 mx-auto bg-gray-500 text-gray-50 border-5 border-gray-700 p-5 flex flex-col sm:flex-row items-center gap-5">
      <button type="button" id="editProfile" class="absolute right-3 top-3 cursor-pointer opacity-80 hover:opacity-100">
        <img src="img/edit.png" alt="Edit profile" class="size-10">
    </button>
      <img src="img/profilepic.png" alt="Profile picture" class="h-28 w-28 rounded-full object-cover border-5 border-gray-700">
      <div class="text-center sm:text-left">
        <h2 id="username" class="md:text-5xl text-3xl font-milker"><?= escapeHtml($user['username']) ?></h2>
        <p class="md:text-xl text-base text-gray-300">Member since <?= escapeHtml($memberSince) ?></p>
      </div>
    </div>

    <br>

    <!-- stats -->
    <div id="stats" class="w-11/12 sm:w-3/4 lg:w-1/2 mx-auto grid grid-cols-2 sm:grid-cols-3 gap-3"></div>

    <br>

    <!-- match history -->
    <div class="w-11/12 sm:w-3/4 lg:w-1/2 mx-auto mb-5 bg-gray-500 text-gray-50 border-5 border-gray-700 p-5">
      <h2 class="md:text-4xl text-2xl font-milker text-center mb-4">Match history</h2>

      <table class="w-full text-center md:text-xl text-base">
        <thead>
          <tr class="font-milker border-b-5 border-gray-700">
            <th class="py-2 text-left">Opponent</th>
            <th class="py-2">Result</th>
            <th class="py-2">Accuracy</th>
            <th class="py-2">Date</th>
          </tr>
        </thead>
        <tbody id="historyBody">
          <tr id="emptyHistory"><td colspan="4" class="py-2 text-gray-300">No matches yet.</td></tr>
        </tbody>
      </table>
    </div>

    <div id="editPopup" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
  <form id="editForm" class="bg-gray-500 text-gray-50 border-5 border-gray-700 p-6 w-11/12 max-w-md flex flex-col gap-4">
    <h2 class="md:text-4xl text-2xl font-milker text-center">Edit profile</h2>

    <div class="flex flex-col items-center gap-2">
      <img id="avatarPreview" src="img/profilepic.png" alt="New picture" class="size-28 rounded-full object-cover border-5 border-gray-700">
      <label for="avatarInput" class="cursor-pointer underline">Change picture</label>
      <input type="file" id="avatarInput" name="avatar" accept="image/*" class="hidden">
    </div>

    <label for="usernameInput" class="text-xl">Username:</label>
    <input type="text" id="usernameInput" name="username" maxlength="15" class="bg-gray-50 text-gray-600 text-xl font-bold px-2">

    <p id="editError" class="text-red-300 hidden"></p>

    <div class="flex gap-3 justify-center">
      <button type="submit" class="font-milker text-2xl px-6 border-5 border-gray-700 hover:bg-gray-400 cursor-pointer">Save</button>
      <button type="button" id="cancelEdit" class="font-milker text-2xl px-6 border-5 border-gray-700 hover:bg-gray-400 cursor-pointer">Cancel</button>
    </div>
  </form>
</div>
    <script>
      // Reuse the server-rendered username in the editor. Match history is pending game integration.
      const profile = {
        username: document.getElementById("username").textContent,
        matches: [],
      };

      // ---------- stats, all worked out from the match list ----------
      const games = profile.matches.length;
      const wins = profile.matches.filter(m => m.won).length;
      const shots = profile.matches.reduce((sum, m) => sum + m.shots, 0);
      const hits = profile.matches.reduce((sum, m) => sum + m.hits, 0);

      const stats = [
        { label: "Games",    value: games },
        { label: "Wins",     value: wins },
        { label: "Losses",   value: games - wins },
        { label: "Win rate", value: games > 0 ? Math.round(wins / games * 100) + "%" : "–" },
        { label: "Shots",    value: shots },
        { label: "Accuracy", value: shots > 0 ? Math.round(hits / shots * 100) + "%" : "–" },
      ];

      const statsBox = document.getElementById("stats");
      for (const stat of stats) {
        const tile = document.createElement("div");
        tile.className = "bg-gray-500 text-gray-50 border-5 border-gray-700 p-3 text-center";
        tile.innerHTML = `
          <div class="md:text-4xl text-2xl font-milker">${stat.value}</div>
          <div class="md:text-lg text-sm text-gray-300">${stat.label}</div>`;
        statsBox.appendChild(tile);
      }

      // ---------- match history ----------
      const historyBody = document.getElementById("historyBody");
      document.getElementById("emptyHistory").hidden = games > 0;
      for (const match of profile.matches) {
        const accuracy = Math.round(match.hits / match.shots * 100);
        const row = document.createElement("tr");
        row.className = "border-b border-gray-700 odd:bg-gray-600/40";
        row.innerHTML = `
          <td class="py-2 text-left font-bold">${match.opponent}</td>
          <td class="py-2 font-milker ${match.won ? "text-green-400" : "text-red-400"}">${match.won ? "WIN" : "LOSS"}</td>
          <td class="py-2">${accuracy}%</td>
          <td class="py-2">${match.date}</td>`;
        historyBody.appendChild(row);
      }
        const popup = document.getElementById("editPopup");
        const avatarInput = document.getElementById("avatarInput");
        const avatarPreview = document.getElementById("avatarPreview");
        const usernameInput = document.getElementById("usernameInput");

        function openPopup() {
        usernameInput.value = profile.username;     // start with the current name
        popup.classList.replace("hidden", "flex");
        }
        function closePopup() {
        popup.classList.replace("flex", "hidden");
        }

        document.getElementById("editProfile").onclick = openPopup;
        document.getElementById("cancelEdit").onclick = closePopup;
        popup.onclick = (e) => { if (e.target === popup) closePopup(); };   // click the dark area to close

        // show the chosen picture right away, before anything is saved
        avatarInput.onchange = () => {
        const file = avatarInput.files[0];
        if (file) avatarPreview.src = URL.createObjectURL(file);
        };

        document.getElementById("editForm").onsubmit = (e) => {
        e.preventDefault();

        // FAKE SAVE for now: just update the page.
        // Later: send new FormData(e.target) to the server, and show its error in #editError if it says no.
        profile.username = usernameInput.value;
        document.getElementById("username").textContent = profile.username;
        closePopup();
        };
    </script>
  </body>
</html>
