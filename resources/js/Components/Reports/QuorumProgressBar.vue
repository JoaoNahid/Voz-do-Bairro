<script setup lang="ts">
import { computed } from 'vue';
import { Progress } from '@/components/ui/progress';
import { Badge } from '@/components/ui/badge';
import { Sparkles, Trophy, CheckCircle, Flame } from 'lucide-vue-next';

interface Props {
  quorumPercentage?: number;
  localScore?: number;
  localUpvotes?: number;
  totalResidents?: number;
  isPromoted?: boolean;
  isResolved?: boolean;
  compact?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  quorumPercentage: 0,
  localScore: 0,
  localUpvotes: 0,
  totalResidents: 0,
  isPromoted: false,
  isResolved: false,
  compact: false,
});

// Calculate remaining local votes needed to hit 60% quorum with min floor of 3
const remainingVotesNeeded = computed(() => {
  const residents = props.totalResidents || 1;
  const targetForQuorum = Math.ceil(0.6 * residents);
  const targetVotes = Math.max(3, targetForQuorum);
  const currentScore = props.localScore ?? 0;
  return Math.max(0, targetVotes - currentScore);
});

// Target quorum progress visual percentage (scaled 0-100% where 100% is the 60% target)
const visualProgress = computed(() => {
  if (props.isPromoted || (props.quorumPercentage >= 60.0 && (props.localUpvotes ?? 0) >= 3)) {
    return 100;
  }
  // Progress towards 60%
  const normalized = ((props.quorumPercentage ?? 0) / 60) * 100;
  return Math.min(100, Math.max(0, Math.round(normalized)));
});

const isGoalReached = computed(() => {
  return props.isPromoted || (props.quorumPercentage >= 60.0 && (props.localUpvotes ?? 0) >= 3);
});
</script>

<template>
  <div class="w-full space-y-1.5" :class="{ 'text-xs': compact, 'text-sm': !compact }">
    <!-- Header: Status / Countdown Text -->
    <div class="flex items-center justify-between gap-2 flex-wrap">
      <div v-if="isResolved && isGoalReached" class="flex items-center gap-1.5">
        <Badge variant="outline" class="bg-emerald-50 text-emerald-800 border-emerald-300 gap-1 font-semibold text-[11px] px-2 py-0.5">
          <Trophy class="w-3.5 h-3.5 text-emerald-600" />
          <span>Prioridade Atendida • Conquista Comunitária</span>
        </Badge>
      </div>

      <div v-else-if="isGoalReached" class="flex items-center gap-1.5">
        <Badge variant="outline" class="bg-emerald-500/10 text-emerald-700 border-emerald-500/30 gap-1 font-bold text-[11px] px-2 py-0.5">
          <Sparkles class="w-3.5 h-3.5 text-emerald-600 animate-pulse" />
          <span>Quórum de 60%+ Atingido • Demanda Prioritária</span>
        </Badge>
      </div>

      <div v-else class="flex items-center gap-1.5 text-slate-700 font-medium">
        <Flame class="w-3.5 h-3.5 text-amber-500" />
        <span class="font-semibold text-slate-900">{{ quorumPercentage.toFixed(1) }}%</span>
        <span class="text-slate-500">de 60% de quórum</span>
      </div>

      <!-- Remaining count indicator -->
      <div v-if="!isGoalReached" class="text-[11px] text-amber-700 font-medium bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
        <span v-if="remainingVotesNeeded > 1">Faltam {{ remainingVotesNeeded }} apoios do bairro</span>
        <span v-else-if="remainingVotesNeeded === 1">Falta apenas 1 apoio do bairro!</span>
        <span v-else>Pronto para promoção</span>
      </div>
      <div v-else class="text-[11px] text-emerald-700 font-medium">
        <span>Meta Superada!</span>
      </div>
    </div>

    <!-- Animated Progress Bar -->
    <div class="relative pt-0.5">
      <Progress
        :model-value="visualProgress"
        class="h-2 bg-slate-100"
        :indicator-class="isGoalReached ? 'bg-emerald-500' : 'bg-gradient-to-r from-amber-400 to-amber-500'"
      />
    </div>

    <!-- Explanatory note in non-compact mode -->
    <div v-if="!compact" class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
      <span>Saldo local: {{ localScore }} morador(es)</span>
      <span>Base do bairro: {{ totalResidents }} morador(es) cadastrado(s)</span>
    </div>
  </div>
</template>
