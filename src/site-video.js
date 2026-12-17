// Public website copies are deployed separately from protected dealer downloads.
export function siteVideoProps() {
  return {
    src: '/media/videos/smartdock-presentation-20261112-h264.mp4',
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
  return siteVideoProps();
}
