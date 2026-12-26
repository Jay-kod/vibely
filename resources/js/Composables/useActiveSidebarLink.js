import { nextTick, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useActiveSidebarLink() {
    const navigation = ref(null);
    const page = usePage();

    const scrollActiveLinkIntoView = () => {
        navigation.value
            ?.querySelector('[aria-current="page"]')
            ?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    };

    onMounted(() => nextTick(scrollActiveLinkIntoView));
    watch(() => page.url, () => nextTick(scrollActiveLinkIntoView), { flush: 'post' });

    return { navigation };
}
