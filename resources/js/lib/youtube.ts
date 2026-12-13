/** The video id in a YouTube address (watch, youtu.be, shorts, embed or live); '' when there is none. */
export function youtubeId(url: string | null | undefined): string {
    const match =
        /(?:youtube\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|embed\/|live\/)|youtu\.be\/)([\w-]{11})(?![\w-])/.exec(
            url ?? '',
        );

    return match ? match[1] : '';
}
