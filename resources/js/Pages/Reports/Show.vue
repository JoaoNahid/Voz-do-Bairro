<script setup lang="ts">
import { computed } from 'vue';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  MapPin,
  Calendar,
  ThumbsUp,
  User,
  CheckCircle2,
  Clock,
  XCircle,
  FileText,
  ShieldCheck,
} from 'lucide-vue-next';
import type { ReportItem } from '@/Components/Reports/ReportCard.vue';

const props = defineProps<{
  open: boolean;
  report: ReportItem | null;
}>();

const emit = defineEmits<{
  (e: 'update:open', val: boolean): void;
}>();

const categoryConfig = computed(() => {
  if (!props.report) return { label: 'Outros', class: 'bg-slate-100 text-slate-700' };
  switch (props.report.category) {
    case 'ods_09':
      return { label: 'ODS 09: Indústria, Inovação e Infraestrutura', class: 'bg-orange-50 text-orange-700 border-orange-200' };
    case 'ods_06':
      return { label: 'ODS 06: Água Potável e Saneamento', class: 'bg-sky-50 text-sky-700 border-sky-200' };
    case 'ods_03':
      return { label: 'ODS 03: Saúde e Bem-estar', class: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    case 'ods_11':
      return { label: 'ODS 11: Cidades e Comunidades Sustentáveis', class: 'bg-amber-50 text-amber-700 border-amber-200' };
    default:
      return { label: 'Outros Problemas de Infraestrutura', class: 'bg-slate-50 text-slate-700 border-slate-200' };
  }
});

const statusConfig = computed(() => {
  if (!props.report) return { label: 'Aberto', class: 'bg-blue-50 text-blue-700', icon: Clock };
  switch (props.report.status) {
    case 'resolvido':
      return { label: 'Demanda Resolvida', class: 'bg-emerald-100 text-emerald-800 border-emerald-300', icon: CheckCircle2 };
    case 'cancelado':
      return { label: 'Demanda Cancelada', class: 'bg-slate-100 text-slate-600 border-slate-300', icon: XCircle };
    default:
      return { label: 'Ocorrência Aberta', class: 'bg-blue-50 text-blue-700 border-blue-200', icon: Clock };
  }
});

const formattedDate = computed(() => {
  if (!props.report?.created_at) return '';
  const d = new Date(props.report.created_at);
  return d.toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' });
});
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent v-if="report" class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
      <DialogHeader>
        <div class="flex flex-wrap items-center gap-2 mb-2">
          <Badge variant="outline" class="text-xs font-semibold py-0.5 px-2.5" :class="categoryConfig.class">
            {{ categoryConfig.label }}
          </Badge>
          <Badge variant="outline" class="text-xs font-medium py-0.5 px-2.5 flex items-center gap-1" :class="statusConfig.class">
            <component :is="statusConfig.icon" class="w-3.5 h-3.5" />
            {{ statusConfig.label }}
          </Badge>
        </div>

        <DialogTitle class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug">
          {{ report.title }}
        </DialogTitle>

        <DialogDescription class="flex flex-wrap items-center gap-4 text-xs text-slate-500 pt-1">
          <span class="flex items-center gap-1">
            <User class="w-3.5 h-3.5 text-slate-400" />
            Relatado por <strong>{{ report.user?.name || 'Munícipe de Pouso Alegre' }}</strong>
          </span>
          <span class="flex items-center gap-1">
            <Calendar class="w-3.5 h-3.5 text-slate-400" />
            {{ formattedDate }}
          </span>
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-6 py-3">
        <!-- Full Description -->
        <div class="space-y-2">
          <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
            <FileText class="w-4 h-4 text-primary" />
            Descrição da Ocorrência
          </h4>
          <p class="text-slate-700 text-sm sm:text-base leading-relaxed bg-slate-50/70 p-4 rounded-xl border border-slate-100 whitespace-pre-line">
            {{ report.description }}
          </p>
        </div>

        <!-- Address Card -->
        <div class="space-y-2">
          <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
            <MapPin class="w-4 h-4 text-primary" />
            Localização Detalhada
          </h4>
          <div class="bg-white p-4 rounded-xl border border-slate-200 space-y-2">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
              <div>
                <span class="text-slate-400 block text-[11px]">Bairro:</span>
                <span class="font-bold text-slate-900">{{ report.address?.bairro || 'Recanto dos Fernandes' }}</span>
              </div>
              <div>
                <span class="text-slate-400 block text-[11px]">Logradouro & Número:</span>
                <span class="font-medium text-slate-800">
                  {{ report.address?.logradouro || 'Via pública' }}, {{ report.address?.numero || 'S/N' }}
                </span>
              </div>
              <div>
                <span class="text-slate-400 block text-[11px]">Município:</span>
                <span class="font-medium text-slate-800">{{ report.address?.cidade || 'Pouso Alegre' }} - {{ report.address?.uf || 'MG' }}</span>
              </div>
              <div>
                <span class="text-slate-400 block text-[11px]">CEP:</span>
                <span class="font-medium text-slate-800">{{ report.address?.cep || '37550-000' }}</span>
              </div>
            </div>
            <div v-if="report.address?.complemento" class="text-xs text-slate-600 pt-2 border-t border-slate-100">
              <span class="text-slate-400 text-[11px] block">Ponto de Referência:</span>
              <span>{{ report.address.complemento }}</span>
            </div>
          </div>
        </div>

        <!-- Impact & Support Banner -->
        <div class="bg-emerald-50/70 border border-emerald-200/80 p-4 rounded-xl flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="p-2 rounded-lg bg-emerald-100 text-emerald-800">
              <ThumbsUp class="w-5 h-5" />
            </div>
            <div>
              <div class="text-sm font-bold text-emerald-950">
                {{ report.votes_count }} apoios comunitários
              </div>
              <div class="text-xs text-emerald-700">
                Ao alcançar 60% dos moradores do bairro, esta demanda ganha relevância prioritária pública.
              </div>
            </div>
          </div>
        </div>
      </div>

      <DialogFooter class="flex sm:justify-end gap-2 pt-2">
        <Button variant="outline" @click="emit('update:open', false)">
          Fechar
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
