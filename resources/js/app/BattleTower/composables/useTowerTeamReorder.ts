import { ref } from 'vue';

export function useTowerTeamReorder<T>(
  team: () => T[],
  onReorder: (reorderedTeam: T[]) => void,
) {
  const draggedIndex = ref<number | null>(null);

  const moveMember = (fromIndex: number, toIndex: number) => {
    const members = team();

    if (fromIndex === toIndex || toIndex < 0 || toIndex >= members.length) {
      return;
    }

    const reorderedTeam = [...members];

    reorderedTeam.splice(toIndex, 0, ...reorderedTeam.splice(fromIndex, 1));

    onReorder(reorderedTeam);
  };

  const dropOn = (index: number) => {
    if (draggedIndex.value !== null) {
      moveMember(draggedIndex.value, index);
    }

    draggedIndex.value = null;
  };

  return { draggedIndex, moveMember, dropOn };
}
