/* Real playback for uploaded lectures (those with an .audio address). Samples keep the old mock player. */
(function () {
  const audio = new Audio(), $ = (id) => document.getElementById(id);
  const find = (id) => TRACKS.find((t) => t.id === id && t.audio);
  let current = null;
  const icons = () => ["p-play", "mini-play"].forEach((id) => { if ($(id)) $(id).innerHTML = audio.paused ? ICONS.play : ICONS.pause; });
  function load(t) {
    current = STATE.currentTrack = t;
    audio.src = t.audio;
    renderPlayer();
    document.querySelectorAll("[data-track-duration]").forEach((el) => { el.textContent = fmtDuration(t.duration); });
  }
  const play = () => audio.play().catch(() => toast("Could not play this recording", "warning"));
  audio.addEventListener("play", icons);
  audio.addEventListener("pause", icons);
  audio.addEventListener("timeupdate", () => {
    if ($("p-current")) $("p-current").textContent = fmtDuration(Math.floor(audio.currentTime));
    if ($("p-fill")) $("p-fill").style.width = (100 * audio.currentTime) / (audio.duration || current.duration || 1) + "%";
  });
  // Capture phase, so these run before the mock handlers.
  document.addEventListener("click", (e) => {
    const stop = () => { e.preventDefault(); e.stopImmediatePropagation(); };
    const row = e.target.closest(".track-row[data-id]"), t = row && !e.target.closest("button, a") && find(row.dataset.id);
    if (t) { stop(); load(t); play(); return; }
    if (!current) return;
    if (e.target.closest("#p-play, #mini-play")) { stop(); audio.paused ? play() : audio.pause(); }
    else if (e.target.closest("#p-track")) {
      stop(); const r = $("p-track").getBoundingClientRect();
      audio.currentTime = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width)) * (audio.duration || current.duration);
    } else if (e.target.closest("#p-download")) {
      stop(); current.downloadable ? (location.href = current.audio + "/download") : toast("Download is off for this lecture", "warning");
    }
  }, true);
  const first = find(new URLSearchParams(location.search).get("id")) || TRACKS.find((t) => t.audio);
  if (first) load(first);
})();
