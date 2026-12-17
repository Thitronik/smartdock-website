// Public website copies are deployed separately from protected dealer downloads.
export function siteVideoProps(language) {
  const french = String(language || '').toLowerCase().split('-')[0] === 'fr';
  return {
    src: french ? '/media/videos/smartdock-presentation-fr-20261113-h264.mp4' : '/media/videos/smartdock-presentation-en-20260709-h264.mp4',
    autoPlay: true,
    muted: true,
    loop: true,
    playsInline: true,
    preload: 'metadata'
  };
}

export function heroVideoProps() {
  return {...siteVideoProps("en"), src:"/media/videos/smartdock-home-1080p.mp4"};
}
