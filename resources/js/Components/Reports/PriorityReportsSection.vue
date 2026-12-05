<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import QuorumProgressBar from '@/Components/Reports/QuorumProgressBar.vue';
import {
  Sparkles,
  Trophy,
  MapPin,
  ArrowRight,
  Flame,
  CheckCircle2,
  Calendar,
  AlertCircle,
  Clock,
} from 'lucide-vue-next';

interface PriorityReport {
  id: number;
  title: string;
  description: string;
  category: string;
  status: string;
  is_promoted: boolean;
  promoted_at: string | null;
  quorum_percentage: number;
  local_score: number;
  local_upvotes_count: number;
  local_downvotes_count: number;
  bairro_residents_count?: number;
  created_at: string;
  address?: {
    bairro: string;
    cidade: string;
    logradouro?: string;
    numero?: string;
  };
  user?: {
    id: number;
    name: string;
  };
}

const emit = defineEmits<{
  (e: 'view-details', report: PriorityReport): void;
  (e: 'explore-feed'): void;
}>();

const activeTab = ref<'aberto' | 'resolvido'>('aberto');
const isLoading = ref(false);
const reports = ref<PriorityReport[]>([]);
const errorMessage = ref<string | null>(null);

async function fetchPriorityReports() {
  isLoading.value = true;
  errorMessage.value = null;

  try {
    const res = await fetch(`/api/reports/priority?status=${activeTab.value}&limit=6`, {
      headers: {
        Accept: 'application/json',
      },
    });

    if (!res.ok) {
      throw new Error(`Erro ao carregar demandas prioritárias: ${res.status}`);
    }

    const data = await res.json();
    reports.value = data.data || [];
  } catch (err: any) {
    console.error('Falha ao buscar demandas prioritárias:', err);
    errorMessage.value = 'Não foi possível carregar as demandas comunitárias em destaque no momento.';
    reports.value = [];
  } finally {
    isLoading.value = false;
  }
}

watch(activeTab, () => {
  fetchPriorityReports();
});

onMounted(() => {
  fetchPriorityReports();
});

function getCategoryBadge(category: string) {
  switch (category) {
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
}

function formatDate(dateStr?: string | null) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
}
</script>

<template>
  <section id="demandas-prioritarias" class="py-12 bg-gradient-to-b from-amber-500/5 via-slate-50 to-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <!-- Section Header -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
        <div>
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-800 text-xs font-bold mb-3">
            <Sparkles class="w-3.5 h-3.5 text-amber-600 animate-pulse" />
            <span>Relevância Pública • Quórum de 60%</span>
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
            Demandas Prioritárias da Comunidade
          </h2>
          <p class="text-slate-600 text-sm sm:text-base mt-1 max-w-2xl">
            Problemas que conquistaram o consenso de mais de 60% dos moradores cadastrados do bairro e se tornaram pautas prioritárias coletivas.
          </p>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center bg-slate-200/80 p-1 rounded-xl self-start md:self-auto shrink-0 border border-slate-300">
          <button
            type="button"
            @click="activeTab = 'aberto'"
            :class="[
              'px-4 py-2 text-xs sm:text-sm font-semibold rounded-lg transition-all flex items-center gap-2',
              activeTab === 'aberto'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            ]"
          >
            <Flame class="w-4 h-4 text-amber-500" />
            <span>Urgências em Aberto</span>
          </button>

          <button
            type="button"
            @click="activeTab = 'resolvido'"
            :class="[
              'px-4 py-2 text-xs sm:text-sm font-semibold rounded-lg transition-all flex items-center gap-2',
              activeTab === 'resolvido'
                ? 'bg-white text-slate-900 shadow-sm'
                : 'text-slate-600 hover:text-slate-900'
            ]"
          >
            <Trophy class="w-4 h-4 text-emerald-600" />
            <span>Conquistas Atendidas</span>
          </button>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="i in 3" :key="i" class="h-64 rounded-2xl bg-slate-100 animate-pulse border border-slate-200" />
      </div>

      <!-- Error State -->
      <div v-else-if="errorMessage" class="p-6 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center gap-3">
        <AlertCircle class="w-5 h-5 shrink-0" />
        <p class="text-sm font-medium">{{ errorMessage }}</p>
      </div>

      <!-- Empty State -->
      <div
        v-else-if="reports.length === 0"
        class="text-center py-12 px-6 rounded-2xl bg-white border border-dashed border-slate-300 shadow-sm"
      >
        <div class="w-12 h-12 mx-auto rounded-full bg-amber-500/10 flex items-center justify-center text-amber-600 mb-3">
          <Sparkles class="w-6 h-6" />
        </div>
        <h3 class="text-base sm:text-lg font-bold text-slate-900">
          {{
            activeTab === 'aberto'
              ? 'Nenhuma demanda atingiu o quórum de 60% ainda'
              : 'Nenhuma conquista prioritária registrada ainda'
          }}
        </h3>
        <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto mt-1 mb-5">
          {{
            activeTab === 'aberto'
              ? 'Apoie os problemas do seu bairro no feed comunitário para ajudá-los a alcançar 60% de aprovação e ganhar destaque na página inicial!'
              : 'Demandas com mais de 60% de quórum que forem concluídas pelo autor serão celebradas aqui como vitórias da mobilização popular.'
          }}
        </p>
        <Button
          variant="default"
          size="sm"
          class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold"
          @click="emit('explore-feed')"
        >
          <span>Explorar e Votar nas Demandas</span>
          <ArrowRight class="w-4 h-4 ml-1.5" />
        </Button>
      </div>

      <!-- Priority Reports Grid (Top 6) -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <Card
          v-for="rep in reports"
          :key="rep.id"
          class="group hover:shadow-lg transition-all duration-300 border-amber-500/30 bg-white flex flex-col justify-between overflow-hidden relative"
        >
          <!-- Top Accent Ribbon -->
          <div
            :class="[
              'h-1.5 w-full',
              activeTab === 'resolvido'
                ? 'bg-gradient-to-r from-emerald-500 to-teal-500'
                : 'bg-gradient-to-r from-amber-500 to-orange-500'
            ]"
          />

          <CardHeader class="p-5 pb-3">
            <div class="flex items-center justify-between gap-2 mb-2">
              <Badge variant="outline" :class="getCategoryBadge(rep.category).class" class="text-xs font-semibold">
                {{ getCategoryBadge(rep.category).label }}
              </Badge>

              <Badge
                variant="outline"
                :class="[
                  'text-xs font-bold gap-1 flex items-center',
                  activeTab === 'resolvido'
                    ? 'bg-emerald-100 text-emerald-800 border-emerald-300'
                    : 'bg-amber-100 text-amber-900 border-amber-300'
                ]"
              >
                <component :is="activeTab === 'resolvido' ? Trophy : Sparkles" class="w-3 h-3" />
                <span>{{ activeTab === 'resolvido' ? 'Conquista 60%+' : 'Prioridade 60%+' }}</span>
              </Badge>
            </div>

            <CardTitle class="text-base sm:text-lg font-bold text-slate-900 line-clamp-2 leading-snug group-hover:text-amber-800 transition-colors">
              {{ rep.title }}
            </CardTitle>

            <CardDescription class="text-xs sm:text-sm text-slate-600 line-clamp-2 mt-1 leading-relaxed">
              {{ rep.description }}
            </CardDescription>
          </CardHeader>

          <CardContent class="px-5 py-2 space-y-3">
            <!-- Quorum Progress Bar Component -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
              <QuorumProgressBar
                :quorum-percentage="rep.quorum_percentage"
                :local-score="rep.local_score"
                :local-upvotes="rep.local_upvotes_count"
                :total-residents="rep.bairro_residents_count ?? 1"
                :is-promoted="rep.is_promoted"
                :is-resolved="rep.status === 'resolvido'"
                :compact="true"
              />
            </div>

            <!-- Neighborhood & Location -->
            <div class="flex items-center gap-1.5 text-xs text-slate-700">
              <MapPin class="w-3.5 h-3.5 text-amber-600 shrink-0" />
              <span class="font-bold text-slate-900 truncate">
                {{ rep.address?.bairro || 'Pouso Alegre' }}
              </span>
              <span v-if="rep.address?.logradouro" class="text-slate-400 truncate text-[11px]">
                • {{ rep.address.logradouro }}
              </span>
            </div>
          </CardContent>

          <CardFooter class="p-5 pt-3 bg-slate-50/60 flex items-center justify-between border-t border-slate-100 text-xs">
            <span class="text-slate-500 text-[11px] flex items-center gap-1">
              <Calendar class="w-3 h-3 text-slate-400" />
              {{ formatDate(rep.promoted_at || rep.created_at) }}
            </span>

            <Button
              variant="ghost"
              size="sm"
              class="text-xs font-bold text-amber-900 hover:text-amber-950 hover:bg-amber-500/10 p-0 h-auto gap-1"
              @click="emit('view-details', rep)"
            >
              <span>Ver Detalhes</span>
              <ArrowRight class="w-3.5 h-3.5" />
            </Button>
          </CardFooter>
        </Card>
      </div>
    </div>
  </section>
</template>
