// Public website copies are deployed separately from protected dealer downloads.
export function siteVideoProps() {
  return {
    src: "https://thitronik-videoarchiv.nbg1.your-objectstorage.com/SMARTDOCK/website/smartdock-presentation-20261112-web.mp4",
    autoPlay: true,
    muted: true,
    loop: true,
    playsInline: true,
    controls: false,
    disablePictureInPicture: true,
    disableRemotePlayback: true,
    tabIndex: -1,
    preload: 'metadata',
    onContextMenu: event => event.preventDefault()
  };
}

export function heroVideoProps() {
  return {...siteVideoProps(),src:"/media/videos/smartdock-home-720p-web.mp4"};
}
