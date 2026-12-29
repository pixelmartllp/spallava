# P.E.A.C.E. motion loop (HyperFrames)

Source of `/webinar/vid/peace-720.mp4` and `/webinar/img/peace-poster.webp`.

    cp website/landing/webinar/fonts/outfit.woff2 website/tools/motion/peace/
    npx -y hyperframes@0.8.159 render website/tools/motion/peace -o peace_master.mp4
    ffmpeg -i peace_master.mp4 -an -vf "scale=720:720:flags=lanczos,format=yuv420p" -c:v libx264 -crf 26 -preset slow -movflags +faststart website/landing/webinar/vid/peace-720.mp4
    ffmpeg -ss 8.9 -i peace_master.mp4 -frames:v 1 -vf scale=720:720 -c:v libwebp -quality 80 website/landing/webinar/img/peace-poster.webp

10 s, 1080x1080, seamless (first and last frame are the empty background). On the page it loads
only when scrolled into view (mc.js) and stays a still for prefers-reduced-motion.
