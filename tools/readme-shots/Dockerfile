# The browser the README screenshots are taken with.
#
# The official Playwright image (Chromium + Node, pinned to the same version
# as package.json), plus one font. The app's font stack starts with
# `system-ui`: on macOS that is San Francisco, on Windows Segoe UI, and in
# this Linux image a fallback without a medium weight, which makes every
# heading look flat. Neither Apple's nor Microsoft's font may be redistributed,
# so the screenshots use Inter (SIL Open Font License), a close relative of
# both, mapped to system-ui and sans-serif below (docs/decisions.md D27).
#
# ffmpeg joins the frames of the screen recordings into animated WebP files
# (record.mjs, compose-recordings.mjs). The ffmpeg that ships with
# Playwright only writes WebM, which a README cannot play inline.
FROM mcr.microsoft.com/playwright:v1.52.0-noble

RUN apt-get update \
    && apt-get install -y --no-install-recommends fonts-inter ffmpeg \
    && rm -rf /var/lib/apt/lists/*

COPY fonts.conf /etc/fonts/local.conf
RUN fc-cache -f
