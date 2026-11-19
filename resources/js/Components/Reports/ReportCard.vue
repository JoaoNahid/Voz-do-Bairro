<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  MapPin,
  Calendar,
  ThumbsUp,
  ArrowRight,
  User,
  CheckCircle2,
  Clock,
  XCircle,
} from 'lucide-vue-next';

export interface ReportItem {
  id: number;
  user_id: number;
  title: string;
  description: string;
  category: string;
  status: string;
  votes_count: number;
  created_at: string;
  user?: {
    id: number;
    name: string;
  };
  address?: {
    id?: number;
    cep: string;
    logradouro: string;
    numero: string;
    complemento?: string | null;
    bairro: string;
    cidade: string;
    uf: string;
  };
}

const props = defineProps<{
  report: ReportItem;
}>();

const emit = defineEmits<{
  (e: 'view-details', report: ReportItem): void;
}>();

const categoryConfig = computed(() => {
  switch (props.report.category) {
    case 'ods_09':
      return { label: 'ODS 09: Infraestrutura', class: 'bg-orange-50 text-orange-700 border-orange-200' };
    case 'ods_06':
      return { label: 'ODS 06: Água & Saneamento', class: 'bg-sky-50 text-sky-700 border-sky-200' };
    case 'ods_03':
      return { label: 'ODS 03: Saúde & Bem-estar', class: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    case 'ods_11':
      return { label: 'ODS 11: Cidades Sustentáveis', class: 'bg-amber-50 text-amber-700 border-amber-200' };
    default:
      return { label: 'Outros Urbanos', class: 'bg-slate-50 text-slate-700 border-slate-200' };
  }
});

const statusConfig = computed(() => {
  switch (props.report.status) {
    case 'resolvido':
      return { label: 'Resolvido', class: 'bg-emerald-100 text-emerald-800 border-emerald-300', icon: CheckCircle2 };
    case 'cancelado':
      return { label: 'Cancelado', class: 'bg-slate-100 text-slate-600 border-slate-300', icon: XCircle };
    default:
      return { label: 'Aberto', class: 'bg-blue-50 text-blue-700 border-blue-200', icon: Clock };
  }
});

const formattedDate = computed(() => {
  if (!props.report.created_at) return '';
  const d = new Date(props.report.created_at);
  return d.toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' });
});
</script>

<template>
  <Card class="hover:shadow-md transition-all duration-200 flex flex-col justify-between border-slate-200 overflow-hidden group">
    <CardHeader class="p-5 pb-3">
      <div class="flex items-center justify-between gap-2 mb-2">
        <Badge variant="outline" class="text-[11px] font-semibold py-0.5 px-2" :class="categoryConfig.class">
          {{ categoryConfig.label }}
        </Badge>
        <Badge variant="outline" class="text-[11px] font-medium py-0.5 px-2 flex items-center gap-1" :class="statusConfig.class">
          <component :is="statusConfig.icon" class="w-3 h-3" />
          {{ statusConfig.label }}
        </Badge>
      </div>

      <CardTitle class="text-base sm:text-lg font-bold text-slate-900 group-hover:text-primary transition-colors line-clamp-2">
        {{ report.title }}
      </CardTitle>

      <CardDescription class="text-xs sm:text-sm text-slate-600 line-clamp-3 mt-1 leading-relaxed">
        {{ report.description }}
      </CardDescription>
    </CardHeader>

    <CardContent class="px-5 py-2 space-y-2">
      <!-- Address -->
      <div class="flex items-center gap-1.5 text-xs text-slate-600">
        <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
        <span class="truncate font-medium text-slate-800">
          {{ report.address?.bairro || 'Pouso Alegre' }}
        </span>
        <span v-if="report.address?.logradouro" class="text-slate-400 truncate">
          • {{ report.address.logradouro }}, {{ report.address.numero }}
        </span>
      </div>

      <!-- Author and Date -->
      <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100">
        <div class="flex items-center gap-1">
          <User class="w-3 h-3 text-slate-400" />
          <span class="truncate max-w-[120px]">{{ report.user?.name || 'Munícipe' }}</span>
        </div>
        <div class="flex items-center gap-1">
          <Calendar class="w-3 h-3 text-slate-400" />
          <span>{{ formattedDate }}</span>
        </div>
      </div>
    </CardContent>

    <CardFooter class="p-5 pt-3 bg-slate-50/50 flex items-center justify-between border-t border-slate-100">
      <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
        <ThumbsUp class="w-3.5 h-3.5 text-primary" />
        <span>{{ report.votes_count }} apoios</span>
      </div>

      <Button
        variant="ghost"
        size="sm"
        @click="emit('view-details', report)"
        class="text-xs font-semibold text-primary hover:text-primary/90 hover:bg-primary/5 p-0 h-auto"
      >
        <span>Ver Detalhes</span>
        <ArrowRight class="w-3.5 h-3.5 ml-1" />
      </Button>
    </CardFooter>
  </Card>
</template>
