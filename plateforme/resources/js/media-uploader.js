import { toast } from './offline';
import { shrink } from './resize-images';

const VIDEO_TYPES = { mp4: 'video/mp4', m4v: 'video/mp4', mov: 'video/quicktime', webm: 'video/webm' };

function send(method, url, body, headers, onProgress) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open(method, url);
        Object.entries(headers).forEach(([name, value]) => request.setRequestHeader(name, value));
        request.upload.onprogress = (event) => event.lengthComputable && onProgress(event.loaded / event.total);
        request.onerror = () => reject(new Error('L’envoi a été coupé. Vérifiez votre connexion puis réessayez.'));
        request.onload = () => {
            let answer = null;

            try {
                answer = JSON.parse(request.responseText);
            } catch {
                // The storage answers with an empty body.
            }

            if (request.status >= 200 && request.status < 300) {
                return resolve(answer);
            }

            const messages = {
                401: 'Votre session a expiré : reconnectez-vous puis réessayez.',
                413: 'Ce fichier est trop lourd.',
                419: 'La page est restée ouverte trop longtemps : rechargez-la puis réessayez.',
                429: 'Trop d’envois d’affilée : patientez un peu puis réessayez.',
            };
            reject(new Error(messages[request.status] ?? Object.values(answer?.errors ?? {})[0]?.[0] ?? 'L’envoi a échoué. Réessayez.'));
        };
        request.send(body);
    });
}

/**
 * Photos and videos of an information: each file is sent as soon as it is chosen, with
 * its progress, then the form only sends the numbers of the files kept.
 */
export default ({ files, maxFiles, videoMaxMb, photoUrl, videoUrl }) => ({
    files: files.map((file) => ({ ...file, key: `f${file.id}`, progress: 100 })),
    maxFiles,
    next: 0,

    get sending() {
        return this.files.some((file) => !file.id);
    },

    init() {
        this.$root.closest('form').addEventListener(
            'submit',
            (event) => {
                if (this.sending) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    toast('Patientez : vos photos et vidéos sont en cours d’envoi.', 'info');
                }
            },
            true,
        );
    },

    async add(event) {
        const chosen = [...event.target.files];
        // Emptied at once: the same file can be chosen again, and nothing is sent twice.
        event.target.value = '';

        const room = this.maxFiles - this.files.length;

        if (chosen.length > room) {
            toast(`Vous pouvez joindre ${this.maxFiles} photos ou vidéos au maximum.`, 'warning');
        }

        // One after the other: gentler on a weak connection.
        const entries = chosen.slice(0, room).map((file) => {
            const extension = file.name.split('.').pop().toLowerCase();
            const isVideo = file.type.startsWith('video/') || extension in VIDEO_TYPES;
            const key = `n${this.next++}`;
            this.files.push({ key, id: null, type: isVideo ? 'video' : 'image', url: URL.createObjectURL(file), progress: 0 });

            return { key, file, isVideo, videoType: VIDEO_TYPES[extension] ?? file.type };
        });

        for (const entry of entries) {
            await this.upload(entry);
        }
    },

    async upload({ key, file, isVideo, videoType }) {
        const item = () => this.files.find((candidate) => candidate.key === key);
        const progress = (share) => {
            if (item()) {
                item().progress = Math.round(share * 100);
            }
        };

        if (!item()) {
            return;
        }

        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content };

        try {
            const form = new FormData();
            let saved;

            if (isVideo) {
                if (file.size > videoMaxMb * 1024 * 1024) {
                    const sizeMb = Math.ceil(file.size / 1024 / 1024);
                    throw new Error(`Cette vidéo fait ${sizeMb} Mo : la limite est de ${videoMaxMb} Mo. Raccourcissez-la ou choisissez une qualité plus basse.`);
                }

                form.append('type', videoType);
                form.append('size', file.size);
                saved = await send('POST', videoUrl, form, headers, () => {});
                await send('PUT', saved.uploadUrl, file, { 'Content-Type': videoType }, progress);
            } else {
                form.append('photo', await shrink(file));
                saved = await send('POST', photoUrl, form, headers, progress);
            }

            if (item()) {
                item().id = saved.id;
            }
        } catch (error) {
            this.remove(key);
            toast(error.message, 'warning');
        }
    },

    remove(key) {
        const item = this.files.find((file) => file.key === key);

        if (item?.url.startsWith('blob:')) {
            URL.revokeObjectURL(item.url);
        }

        this.files = this.files.filter((file) => file.key !== key);
    },
});
