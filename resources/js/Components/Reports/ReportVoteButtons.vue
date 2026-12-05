<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { ThumbsUp, ThumbsDown, Loader2 } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { useToast } from '@/components/ui/toast/use-toast';

interface Props {
  reportId: number;
  upvotesCount: number;
  downvotesCount: number;
  score?: number;
  userVote?: 'favorable' | 'unfavorable' | null;
  isAuthor?: boolean;
  status?: string;
  size?: 'sm' | 'default';
}

const props = withDefaults(defineProps<Props>(), {
  score: 0,
  userVote: null,
  isAuthor: false,
  status: 'aberto',
  size: 'sm',
});

const emit = defineEmits<{
  (e: 'voted', payload: {
    reportId: number;
    upvotesCount: number;
    downvotesCount: number;
    score: number;
    userVote: 'favorable' | 'unfavorable' | null;
  }): void;
  (e: 'require-auth'): void;
}>();

const { toast } = useToast();

const localUpvotes = ref(props.upvotesCount);
const localDownvotes = ref(props.downvotesCount);
const localScore = ref(props.score);
const localUserVote = ref<'favorable' | 'unfavorable' | null>(props.userVote);
const isVoting = ref(false);

watch(() => props.upvotesCount, (val) => { localUpvotes.value = val; });
watch(() => props.downvotesCount, (val) => { localDownvotes.value = val; });
watch(() => props.score, (val) => { localScore.value = val; });
watch(() => props.userVote, (val) => { localUserVote.value = val; });

const isClosed = computed(() => props.status !== 'aberto');

const handleVote = async (type: 'favorable' | 'unfavorable') => {
  if (props.isAuthor) {
    toast({
      title: 'Ação não permitida',
      description: 'Você é o autor deste relato e já manifestou seu apoio ao criá-lo.',
      variant: 'destructive',
    });
    return;
  }

  if (isClosed.value) {
    toast({
      title: 'Votação encerrada',
      description: 'Este relato não está mais aberto para receber votos.',
      variant: 'destructive',
    });
    return;
  }

  if (isVoting.value) return;

  // Snapshot anterior para rollback
  const prevUpvotes = localUpvotes.value;
  const prevDownvotes = localDownvotes.value;
  const prevScore = localScore.value;
  const prevVote = localUserVote.value;

  // Atualização otimista imediata
  if (prevVote === type) {
    // Cancelamento (toggle)
    if (type === 'favorable') localUpvotes.value = Math.max(0, localUpvotes.value - 1);
    else localDownvotes.value = Math.max(0, localDownvotes.value - 1);
    localUserVote.value = null;
  } else if (prevVote !== null) {
    // Alternância
    if (type === 'favorable') {
      localUpvotes.value += 1;
      localDownvotes.value = Math.max(0, localDownvotes.value - 1);
    } else {
      localDownvotes.value += 1;
      localUpvotes.value = Math.max(0, localUpvotes.value - 1);
    }
    localUserVote.value = type;
  } else {
    // Novo voto
    if (type === 'favorable') localUpvotes.value += 1;
    else localDownvotes.value += 1;
    localUserVote.value = type;
  }
  localScore.value = localUpvotes.value - localDownvotes.value;

  isVoting.value = true;

  try {
    const res = await fetch(`/api/reports/${props.reportId}/votes`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ type }),
    });

    if (res.status === 401) {
      // Reverter estado
      localUpvotes.value = prevUpvotes;
      localDownvotes.value = prevDownvotes;
      localScore.value = prevScore;
      localUserVote.value = prevVote;

      toast({
        title: 'Autenticação necessária',
        description: 'Faça login para expressar seu apoio ou contestação aos relatos comunitários.',
      });
      emit('require-auth');
      return;
    }

    const data = await res.json();

    if (!res.ok) {
      throw new Error(data.message || 'Falha ao processar voto.');
    }

    const reportData = data.report;
    localUpvotes.value = reportData.upvotes_count;
    localDownvotes.value = reportData.downvotes_count;
    localScore.value = reportData.score;
    localUserVote.value = reportData.user_vote;

    emit('voted', {
      reportId: props.reportId,
      upvotesCount: reportData.upvotes_count,
      downvotesCount: reportData.downvotes_count,
      score: reportData.score,
      userVote: reportData.user_vote,
    });

    toast({
      title: 'Voto registrado',
      description: data.message,
    });
  } catch (error: any) {
    // Rollback para estado prévio
    localUpvotes.value = prevUpvotes;
    localDownvotes.value = prevDownvotes;
    localScore.value = prevScore;
    localUserVote.value = prevVote;

    toast({
      title: 'Erro ao votar',
      description: error.message || 'Não foi possível registrar seu voto no momento.',
      variant: 'destructive',
    });
  } finally {
    isVoting.value = false;
  }
};
</script>

<template>
  <div class="inline-flex items-center gap-1.5" :class="{ 'opacity-60 pointer-events-none': isClosed }">
    <!-- Botão Favorável (Apoio 👍) -->
    <Button
      type="button"
      :variant="localUserVote === 'favorable' ? 'default' : 'outline'"
      :size="size === 'sm' ? 'sm' : 'default'"
      :disabled="isVoting || isAuthor || isClosed"
      @click.stop="handleVote('favorable')"
      :class="[
        'transition-all duration-200 gap-1.5 font-medium',
        localUserVote === 'favorable'
          ? 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 shadow-sm'
          : 'border-slate-200 text-slate-700 hover:text-emerald-700 hover:bg-emerald-50 hover:border-emerald-300',
        size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-10 px-4 text-sm',
      ]"
      :title="isAuthor ? 'Você é o autor deste relato' : 'Votar a favor deste relato'"
    >
      <ThumbsUp
        :class="[
          size === 'sm' ? 'w-3.5 h-3.5' : 'w-4 h-4',
          localUserVote === 'favorable' ? 'fill-current' : '',
        ]"
      />
      <span>{{ localUpvotes }}</span>
      <span class="sr-only sm:not-sr-only">Apoiar</span>
    </Button>

    <!-- Botão Desfavorável (Contestação 👎) -->
    <Button
      type="button"
      :variant="localUserVote === 'unfavorable' ? 'default' : 'outline'"
      :size="size === 'sm' ? 'sm' : 'default'"
      :disabled="isVoting || isAuthor || isClosed"
      @click.stop="handleVote('unfavorable')"
      :class="[
        'transition-all duration-200 gap-1.5 font-medium',
        localUserVote === 'unfavorable'
          ? 'bg-rose-600 hover:bg-rose-700 text-white border-rose-600 shadow-sm'
          : 'border-slate-200 text-slate-700 hover:text-rose-700 hover:bg-rose-50 hover:border-rose-300',
        size === 'sm' ? 'h-8 px-2.5 text-xs' : 'h-10 px-4 text-sm',
      ]"
      :title="isAuthor ? 'Você é o autor deste relato' : 'Contestar este relato'"
    >
      <ThumbsDown
        :class="[
          size === 'sm' ? 'w-3.5 h-3.5' : 'w-4 h-4',
          localUserVote === 'unfavorable' ? 'fill-current' : '',
        ]"
      />
      <span>{{ localDownvotes }}</span>
      <span class="sr-only sm:not-sr-only">Contestar</span>
    </Button>

    <Loader2 v-if="isVoting" class="w-3.5 h-3.5 animate-spin text-slate-400 ml-1" />
  </div>
</template>
