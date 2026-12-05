<script setup lang="ts">
import { ref } from 'vue';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Search, RefreshCw, Flame, Clock } from 'lucide-vue-next';

export interface Filters {
  search: string;
  neighborhood: string;
  category: string;
  status: string;
  sort: string;
}

const props = defineProps<{
  availableNeighborhoods: string[];
  modelValue: Filters;
  isLoading?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', val: Filters): void;
  (e: 'filter'): void;
  (e: 'reset'): void;
}>();

const categories = [
  { id: '', label: 'Todas as Categorias' },
  { id: 'ods_09', label: 'ODS 09: Vias & Asfalto' },
  { id: 'ods_06', label: 'ODS 06: Água & Esgoto' },
  { id: 'ods_03', label: 'ODS 03: Saúde & Limpeza' },
  { id: 'ods_11', label: 'ODS 11: Iluminação & Praças' },
  { id: 'other', label: 'Outros Urbanos' },
];

const statuses = [
  { id: 'aberto', label: 'Abertos (Em Andamento)' },
  { id: 'resolvido', label: 'Resolvidos' },
  { id: 'cancelado', label: 'Cancelados' },
  { id: '', label: 'Todos os Status' },
];

function updateFilter<K extends keyof Filters>(key: K, value: string) {
  const updated = { ...props.modelValue, [key]: value };
  emit('update:modelValue', updated);
  emit('filter');
}

function handleReset() {
  emit('reset');
}
</script>

<template>
  <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
    <!-- Top Row: Search and Neighborhood -->
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
      <!-- Search Input -->
      <div class="sm:col-span-7 relative">
        <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
        <Input
          :value="modelValue.search"
          @input="updateFilter('search', ($event.target as HTMLInputElement).value)"
          placeholder="Buscar por palavra-chave (ex.: buraco, vazamento, praça)..."
          class="pl-9 text-xs sm:text-sm"
        />
      </div>

      <!-- Neighborhood Select -->
      <div class="sm:col-span-5 flex gap-2">
        <select
          :value="modelValue.neighborhood"
          @change="updateFilter('neighborhood', ($event.target as HTMLSelectElement).value)"
          class="w-full text-xs sm:text-sm bg-white border border-slate-200 rounded-md px-3 py-2 text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
        >
          <option value="">Todos os Bairros de Pouso Alegre</option>
          <option
            v-for="b in availableNeighborhoods"
            :key="b"
            :value="b"
          >
            {{ b }}
          </option>
        </select>

        <Button
          variant="outline"
          size="sm"
          @click="handleReset"
          title="Limpar filtros"
          class="shrink-0 text-slate-500 hover:text-slate-800"
        >
          <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isLoading }" />
        </Button>
      </div>
    </div>

    <!-- Bottom Row: ODS Categories & Sorting / Status -->
    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
      <!-- Categories Pills -->
      <div class="flex flex-wrap items-center gap-1.5 overflow-x-auto py-1">
        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          @click="updateFilter('category', cat.id)"
          class="text-xs px-2.5 py-1 rounded-full font-medium transition-all"
          :class="modelValue.category === cat.id
            ? 'bg-primary text-white shadow-sm'
            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
        >
          {{ cat.label }}
        </button>
      </div>

      <!-- Sorting & Status Selects -->
      <div class="flex flex-wrap items-center gap-3 text-xs">
        <!-- Sort Order -->
        <div class="flex items-center gap-1.5">
          <span class="text-slate-500 font-medium">Ordenar:</span>
          <select
            :value="modelValue.sort || 'latest'"
            @change="updateFilter('sort', ($event.target as HTMLSelectElement).value)"
            class="bg-slate-50 border border-slate-200 rounded px-2 py-1 text-slate-700 text-xs focus:outline-none focus:ring-1 focus:ring-primary font-medium"
          >
            <option value="latest">Mais Recentes</option>
            <option value="most_supported">🔥 Mais Apoiados</option>
          </select>
        </div>

        <!-- Status Select -->
        <div class="flex items-center gap-1.5">
          <span class="text-slate-500 font-medium">Status:</span>
          <select
            :value="modelValue.status"
            @change="updateFilter('status', ($event.target as HTMLSelectElement).value)"
            class="bg-slate-50 border border-slate-200 rounded px-2 py-1 text-slate-700 text-xs focus:outline-none focus:ring-1 focus:ring-primary"
          >
            <option v-for="st in statuses" :key="st.id" :value="st.id">
              {{ st.label }}
            </option>
          </select>
        </div>
      </div>
    </div>
  </div>
</template>
