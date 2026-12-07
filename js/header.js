// Shared site header. Use it on any page with: <site-header></site-header>
// Load this file in the <head> WITHOUT defer, so the header exists before the page's own scripts run.

class SiteHeader extends HTMLElement {
  connectedCallback() {
    this.className = "block";   // custom tags are inline by default

    this.innerHTML = `
      <div class="bg-gray-500 flex flex-row items-center justify-between px-3 sm:px-5 border-b-gray-700 border-b-5 h-20 sm:h-25">
        <a href="index.html" id="home"><img src="img/home.png" alt="Home" class="h-12 w-12 sm:h-16 sm:w-16 rounded-full object-cover border-3 border-gray-700"></a>

        <h1 class="text-2xl sm:text-3xl md:text-5xl text-gray-50 font-milker">Battleships</h1>

        <div class="relative">
          <button type="button" id="profileButton" aria-controls="box" aria-expanded="false" class="cursor-pointer">
            <img src="img/profilepic.png" alt="Profile" class="h-12 w-12 sm:h-16 sm:w-16 rounded-full object-cover border-3 border-gray-700">
          </button>
          <div id="box" class="absolute top-full right-0 mt-2 bg-gray-500 border-5 border-gray-700 p-4 w-48 z-50 hidden flex-col gap-2">
            <a href="profile.php" class="font-bold text-gray-50 hover:underline">Profile</a>
            <form action="logout.php" method="post">
              <input type="hidden" name="csrf_token">
              <button type="submit" class="font-bold text-gray-50 text-left cursor-pointer hover:underline">Log out</button>
            </form>
          </div>
          <p id="sessionError" role="alert" hidden class="absolute top-full right-0 mt-2 bg-gray-700 text-gray-50 p-2 w-48 z-50">Could not check your session. Try again.</p>
        </div>
      </div>`;

    // grey out the home button when we're already on the home page
    const page = window.location.pathname.split("/").pop();
    if (page === "" || page === "index.html") {
      this.querySelector("#home").classList.add("pointer-events-none", "opacity-50");
    }

    const profileButton = this.querySelector("#profileButton");
    const menu = this.querySelector("#box");
    const sessionError = this.querySelector("#sessionError");

    profileButton.onclick = async () => {
      if (profileButton.getAttribute("aria-expanded") === "true") {
        menu.classList.replace("flex", "hidden");
        profileButton.setAttribute("aria-expanded", "false");
        return;
      }

      profileButton.disabled = true;
      sessionError.hidden = true;
      try {
        // Check the server on each open so changes from other tabs are picked up.
        const response = await fetch("session.php", { cache: "no-store" });
        if (!response.ok) {
          throw new Error("Session request failed");
        }

        const session = await response.json();
        if (!session.loggedIn) {
          window.location.href = "login.php";
          return;
        }

        // Submit the session token with the logout form.
        menu.querySelector('[name="csrf_token"]').value = session.csrfToken;
        menu.classList.replace("hidden", "flex");
        profileButton.setAttribute("aria-expanded", "true");
      } catch {
        sessionError.hidden = false;
      } finally {
        profileButton.disabled = false;
      }
    };
  }
}

customElements.define("site-header", SiteHeader);
