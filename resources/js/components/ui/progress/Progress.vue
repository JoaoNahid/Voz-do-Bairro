<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { ProgressIndicator, ProgressRoot } from 'radix-vue';
import { cn } from '@/lib/utils';

interface Props {
  modelValue?: number | null;
  max?: number;
  class?: HTMLAttributes['class'];
  indicatorClass?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: 0,
  max: 100,
});
</script>

<template>
  <ProgressRoot
    :model-value="props.modelValue"
    :max="props.max"
    :class="
      cn(
        'relative h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800',
        props.class,
      )
    "
  >
    <ProgressIndicator
      :class="
        cn(
          'h-full w-full flex-1 bg-amber-500 transition-all duration-500 ease-in-out',
          props.indicatorClass,
        )
      "
      :style="`transform: translateX(-${100 - (props.modelValue ?? 0)}%);`"
    />
  </ProgressRoot>
</template>
