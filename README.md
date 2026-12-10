# 🧮 Quick Math Arena — Four Operations Math Competition (PWA)

A fast-paced, team-based four operations math competition designed as an installable **Progressive Web App (PWA)** with a mobile-first game-show interface.

## 🌐 Live Demo & Mobile App Install

Play directly in your browser or install it onto your phone's home screen:  
👉 **[Play Quick Math Arena Live](https://urazkaan.github.io/Math_Competition/)**

> **📲 How to Install on Mobile:** Open the live link on Chrome (Android) or Safari (iOS) and tap **"Install"** in the top bar (or *"Add to Home Screen"* in browser settings) to use it as a standalone offline app.

## 🎮 Game Rules & Mechanics

* **Random Questions:** Each round generates two random numbers and a random arithmetic operation (`+`, `-`, `×`, `÷`).
* **Dynamic Spin Timer:** Before each question locks in, the slots spin for a random **1 to 10 seconds**.
* **Absolute Value Scoring:** Points awarded equal the absolute value of the result (negative results add their positive value).
* **Round & Set System:**
  * Up to **5 rounds** are played per set; the higher-scoring team earns **1 Set Point**.
  * First team to reach **3 Set Points** wins the match.

## 📱 Features & Project Structure

* **Installable PWA & Offline Support:** Powered by `manifest.json`, custom vector `icon.svg`, and `sw.js` service worker caching.
* **Mobile-First UX:** Sticky bottom thumb dock, bottom-sheet match summary, safe-area support, and toggleable haptic vibration feedback.
* **Dual Backend Option:**
  * `index.html` — Static PWA edition ready for **GitHub Pages**.
  * `quiz_competition.php` — Optional **PHP Edition** with server-side `$_SESSION` match history tracking.

## 🛠️ Built With

* **HTML5 & CSS3** (Responsive Mobile-First UI, Safe-Area Insets)
* **Vanilla JavaScript** (Game Engine, Service Worker, Web Vibration API)
* **PWA Standards** (Web App Manifest & Offline Cache)
* **PHP 8+** (Optional server-side match history)

## 🚀 Deployment on GitHub Pages

1. Upload `index.html`, `manifest.json`, `icon.svg`, and `sw.js` to the root of your repository.
2. Navigate to **Settings > Pages**.
3. Under **Source**, select the `main` branch and `/ (root)` folder, then click **Save**.
4. Visit `https://urazkaan.github.io/Math_Competition/` to play and install!

## 📝 License

This project is licensed under the [MIT](LICENSE) License.
