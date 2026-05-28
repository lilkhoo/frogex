import { ref, watch, onBeforeUnmount } from 'vue';

/**
 * Tween a numeric ref/getter smoothly using requestAnimationFrame.
 * Re-tweens setiap kali source berubah.
 *
 * @param {() => number} source  reactive getter (computed atau function yg return number)
 * @param {object} opts
 *   - duration: ms (default 700)
 *   - easing:   fn (t in 0..1) => 0..1 (default easeOutCubic)
 *   - immediate: bool — jika true, langsung mulai dari 0 ke target saat mount
 * @returns Ref<number>  — nilai yg ditween
 */
export function useTween(source, opts = {}) {
    const duration  = opts.duration ?? 700;
    const easing    = opts.easing   ?? ((t) => 1 - Math.pow(1 - t, 3));
    const immediate = opts.immediate ?? true;

    const current = ref(immediate ? 0 : (typeof source === 'function' ? source() : source.value));

    let frameId = null;
    let startTime = 0;
    let startVal = current.value;
    let endVal   = current.value;

    const stepFn = (now) => {
        if (!startTime) startTime = now;
        const elapsed = now - startTime;
        const t = Math.min(1, elapsed / duration);
        const eased = easing(t);
        current.value = startVal + (endVal - startVal) * eased;
        if (t < 1) {
            frameId = requestAnimationFrame(stepFn);
        } else {
            frameId = null;
        }
    };

    const animateTo = (target) => {
        if (frameId) cancelAnimationFrame(frameId);
        startVal = current.value;
        endVal = Number(target) || 0;
        startTime = 0;
        frameId = requestAnimationFrame(stepFn);
    };

    watch(source, (val) => animateTo(val), { immediate: true });

    onBeforeUnmount(() => {
        if (frameId) cancelAnimationFrame(frameId);
    });

    return current;
}

/**
 * Tween an array of numbers element-wise (untuk SVG points, dll).
 * Source bisa berubah panjang — array di-padded/dipotong.
 *
 * @param {() => number[]} source  reactive getter array of numbers
 * @param {object} opts  sama dgn useTween
 * @returns Ref<number[]>
 */
export function useTweenArray(source, opts = {}) {
    const duration  = opts.duration ?? 700;
    const easing    = opts.easing   ?? ((t) => 1 - Math.pow(1 - t, 3));
    const immediate = opts.immediate ?? true;

    const initial = typeof source === 'function' ? source() : source.value;
    const current = ref(immediate ? new Array(initial.length).fill(0) : [...initial]);

    let frameId = null;
    let startTime = 0;
    let startArr = [...current.value];
    let endArr   = [...current.value];

    const stepFn = (now) => {
        if (!startTime) startTime = now;
        const elapsed = now - startTime;
        const t = Math.min(1, elapsed / duration);
        const eased = easing(t);
        const next = new Array(endArr.length);
        for (let i = 0; i < endArr.length; i++) {
            const s = startArr[i] ?? 0;
            const e = endArr[i] ?? 0;
            next[i] = s + (e - s) * eased;
        }
        current.value = next;
        if (t < 1) {
            frameId = requestAnimationFrame(stepFn);
        } else {
            frameId = null;
        }
    };

    const animateTo = (target) => {
        if (frameId) cancelAnimationFrame(frameId);
        const targetArr = Array.isArray(target) ? target.map(Number) : [];
        /* Pad startArr untuk match length kalau berubah */
        startArr = current.value.slice();
        if (startArr.length < targetArr.length) {
            const lastVal = startArr.length ? startArr[startArr.length - 1] : 0;
            while (startArr.length < targetArr.length) startArr.push(lastVal);
        } else if (startArr.length > targetArr.length) {
            startArr.length = targetArr.length;
        }
        endArr = targetArr;
        startTime = 0;
        frameId = requestAnimationFrame(stepFn);
    };

    watch(source, (val) => animateTo(val), { immediate: true, deep: true });

    onBeforeUnmount(() => {
        if (frameId) cancelAnimationFrame(frameId);
    });

    return current;
}
