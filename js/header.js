// Shared site header. Use it on any page with: <site-header></site-header>
// Load this file in the <head> WITHOUT defer, so the header exists before the page's own scripts run.

let isLoggedIn = localStorage.getItem("loggedIn") === "true";

class SiteHeader extends HTMLElement {
  connectedCallback() {
    this.className = "block";   // custom tags are inline by default

    this.innerHTML = `
      <div class="bg-gray-500 flex flex-row items-center justify-between px-3 sm:px-5 border-b-gray-700 border-b-5 h-20 sm:h-25">
        <a href="index.html" id="home"><img src="img/home.png" alt="Home" class="h-12 w-12 sm:h-16 sm:w-16 rounded-full object-cover border-3 border-gray-700"></a>

        <h1 class="text-2xl sm:text-3xl md:text-5xl text-gray-50 font-milker">Battleships</h1>

        <div class="relative">
          <button type="button" id="profileButton" class="cursor-pointer">
            <img src="img/profilepic.png" alt="Profile" class="h-12 w-12 sm:h-16 sm:w-16 rounded-full object-cover border-3 border-gray-700">
          </button>
          <div id="box" class="absolute top-full right-0 mt-2 bg-gray-500 border-5 border-gray-700 p-4 w-48 z-50 hidden flex-col gap-2">
            <a href="profile.html" class="font-bold text-gray-50 hover:underline">Profile</a>
            <button type="button" id="logoutButton" class="font-bold text-gray-50 text-left cursor-pointer hover:underline">Log out</button>
          </div>
        </div>
      </div>`;

    // grey out the home button when we're already on the home page
    const page = window.location.pathname.split("/").pop();
    if (page === "" || page === "index.html") {
      this.querySelector("#home").classList.add("pointer-events-none", "opacity-50");
    }

    // profile button: go to login, or open the menu if logged in
    this.querySelector("#profileButton").onclick = () => {
      if (!isLoggedIn) {
        window.location.href = "login.html";
      } else {
        const box = this.querySelector("#box");
        box.classList.toggle("hidden");
        box.classList.toggle("flex");   // swap hidden <-> flex, so the links stack when it's open
      }
    };

    // log out: forget the login and go home
    this.querySelector("#logoutButton").onclick = () => {
      localStorage.removeItem("loggedIn");
      window.location.href = "index.html";
    };
  }
}

customElements.define("site-header", SiteHeader);