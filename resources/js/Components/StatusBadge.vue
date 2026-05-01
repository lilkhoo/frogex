<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    type:   { type: String, default: 'attendance' }, // attendance | activity | request
});

const map = {
    attendance: {
        present: { cls: 'badge-success', label: 'Hadir' },
        sick:    { cls: 'badge-info', label: 'Sakit' },
        leave:   { cls: 'badge-warning', label: 'Izin' },
        absent:  { cls: 'badge-danger', label: 'Absen' },
    },
    activity: {
        planned:     { cls: 'badge-neutral', label: 'Direncanakan' },
        in_progress: { cls: 'badge-warning', label: 'Dikerjakan' },
        completed:   { cls: 'badge-success', label: 'Selesai' },
        delayed:     { cls: 'badge-danger',  label: 'Terlambat' },
    },
    request: {
        pending:  { cls: 'badge-warning', label: 'Menunggu' },
        approved: { cls: 'badge-success', label: 'Disetujui' },
        rejected: { cls: 'badge-danger',  label: 'Ditolak' },
    },
    role: {
        super_admin:  { cls: 'badge-brand',   label: 'Super Admin' },
        admin_proyek: { cls: 'badge-info',    label: 'Admin Proyek' },
        supervisor:   { cls: 'badge-warning', label: 'Supervisor' },
        karyawan:     { cls: 'badge-success', label: 'Karyawan' },
    },
};

const meta = computed(() => map[props.type]?.[props.status] ?? { cls: 'badge-neutral', label: props.status });
</script>

<template>
    <span :class="meta.cls">{{ meta.label }}</span>
</template>
