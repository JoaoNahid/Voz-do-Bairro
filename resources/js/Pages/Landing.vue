<script setup lang="ts">
import PriorityReportsSection from '@/Components/Reports/PriorityReportsSection.vue';

const emit = defineEmits<{
  (e: 'view-details', report: any): void;
  (e: 'explore-feed'): void;
}>();
</script>

<template>
  <PriorityReportsSection
    @explore-feed="emit('explore-feed')"
    @view-details="(rep) => emit('view-details', rep)"
  />
</template>
