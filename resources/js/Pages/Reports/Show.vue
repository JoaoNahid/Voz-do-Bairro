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
import ReportVoteButtons from '@/Components/Reports/ReportVoteButtons.vue';
import QuorumProgressBar from '@/Components/Reports/QuorumProgressBar.vue';
import {
  MapPin,
  Calendar,
  ThumbsUp,
  User,
  CheckCircle2,
  Clock,
  XCircle,
  FileText,
  Sparkles,
  Trophy,
} from 'lucide-vue-next';
import type { ReportItem } from '@/Components/Reports/ReportCard.vue';

const props = defineProps<{
  open: boolean;
  report: ReportItem | null;
  currentUserId?: number | null;
}>();

const emit = defineEmits<{
  (e: 'update:open', val: boolean): void;
  (e: 'voted', payload: any): void;
  (e: 'require-auth'): void;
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

const handleVoted = (payload: any) => {
  if (props.report && props.report.id === payload.reportId) {
    props.report.upvotes_count = payload.upvotesCount;
    props.report.downvotes_count = payload.downvotesCount;
    props.report.score = payload.score;
    props.report.votes_count = payload.upvotesCount;
    props.report.user_vote = payload.userVote;
  }
  emit('voted', payload);
};
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent v-if="report" class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
      <DialogHeader>
        <div class="flex flex-wrap items-center gap-2 mb-2">
          <Badge variant="outline" class="text-xs font-semibold py-0.5 px-2.5" :class="categoryConfig.class">
            {{ categoryConfig.label }}
          </Badge>
          <Badge
            v-if="report.is_promoted && report.status === 'resolvido'"
            variant="outline"
            class="text-xs font-bold py-0.5 px-2.5 flex items-center gap-1 bg-emerald-100 text-emerald-900 border-emerald-300"
          >
            <Trophy class="w-3.5 h-3.5 text-emerald-600" />
            <span>Prioridade Atendida • Conquista</span>
          </Badge>
          <Badge
            v-else-if="report.is_promoted"
            variant="outline"
            class="text-xs font-bold py-0.5 px-2.5 flex items-center gap-1 bg-amber-100 text-amber-900 border-amber-300"
          >
            <Sparkles class="w-3.5 h-3.5 text-amber-600 animate-pulse" />
            <span>Demanda Prioritária 60%+</span>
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

        <!-- Quorum & Relevance Progress -->
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
          <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 mb-2">
            <Sparkles class="w-4 h-4 text-amber-500" />
            Quórum de Relevância Pública do Bairro
          </h4>
          <QuorumProgressBar
            :quorum-percentage="report.quorum_percentage ?? 0"
            :local-score="report.local_score ?? 0"
            :local-upvotes="report.local_upvotes_count ?? 0"
            :total-residents="report.bairro_residents_count ?? 1"
            :is-promoted="report.is_promoted ?? false"
            :is-resolved="report.status === 'resolvido'"
            :compact="false"
          />
        </div>

        <!-- Impact & Support Banner with Interactive Voting -->
        <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="p-2.5 rounded-xl bg-primary/10 text-primary shrink-0">
              <ThumbsUp class="w-5 h-5" />
            </div>
            <div>
              <div class="text-sm font-bold text-slate-900">
                Apoio e Relevância Comunitária
              </div>
              <div class="text-xs text-slate-500">
                Saldo atual: <strong>{{ report.score ?? (report.upvotes_count ?? report.votes_count) }}</strong> pontos ({{ report.upvotes_count ?? report.votes_count }} apoios / {{ report.downvotes_count ?? 0 }} contestações).
              </div>
            </div>
          </div>

          <ReportVoteButtons
            :report-id="report.id"
            :upvotes-count="report.upvotes_count ?? report.votes_count ?? 0"
            :downvotes-count="report.downvotes_count ?? 0"
            :score="report.score ?? 0"
            :user-vote="report.user_vote"
            :is-author="Boolean(currentUserId && report.user_id === currentUserId)"
            :status="report.status"
            size="default"
            @voted="handleVoted"
            @require-auth="emit('require-auth')"
          />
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
