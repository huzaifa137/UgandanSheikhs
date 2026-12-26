<div class="player" id="shell-player">
  <div class="player-track">
    <img data-track-art alt="" />
    <div class="info">
      <div class="title truncate" data-track-title></div>
      <a class="artist truncate" data-track-artist></a>
    </div>
    <button class="icon-btn" id="player-like" aria-label="Like">@icon('heart')</button>
    <button class="icon-btn" id="player-more" aria-label="More options">@icon('more')</button>
  </div>
  <div class="player-center">
    <div class="player-controls">
      <button class="icon-btn" id="p-shuffle" aria-label="Shuffle">@icon('shuffle')</button>
      <button class="icon-btn" id="p-prev" aria-label="Previous">@icon('skipBack')</button>
      <button class="play-toggle" id="p-play" aria-label="Play">@icon('play')</button>
      <button class="icon-btn" id="p-next" aria-label="Next">@icon('skipFwd')</button>
      <button class="icon-btn" id="p-repeat" aria-label="Repeat">@icon('repeat')</button>
    </div>
    <div class="player-progress">
      <span id="p-current">0:00</span>
      <div class="progress-track" id="p-track"><div class="progress-fill" id="p-fill" style="width:0%"></div></div>
      <span data-track-duration></span>
    </div>
  </div>
  <div class="player-right">
    <button class="icon-btn" id="p-queue" aria-label="Queue">@icon('queue')</button>
    <button class="icon-btn" id="p-lyrics" aria-label="Transcript">@icon('mic')</button>
    <button class="icon-btn" id="p-cast" aria-label="Devices">@icon('cast')</button>
    <button class="icon-btn" id="p-download" aria-label="Download status">@icon('download')</button>
    <div class="volume-wrap">
      @icon('volume')
      <div class="progress-track" id="p-volume-track"><div class="progress-fill" id="p-volume-fill" style="width:70%"></div></div>
    </div>
  </div>

</div>
<div class="mini-player" id="shell-mini-player">
    <img data-track-art alt="" />
    <div class="info">
      <div class="title truncate" data-track-title></div>
      <div class="artist truncate" data-track-artist></div>
    </div>
    <button class="icon-btn" id="mini-play" aria-label="Play">@icon('play')</button>
    <button class="icon-btn" id="mini-next" aria-label="Next">@icon('skipFwd')</button>
  
</div>
