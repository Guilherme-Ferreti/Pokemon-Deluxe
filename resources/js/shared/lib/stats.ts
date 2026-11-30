export function formatMultiplier(multiplier: number): string {
  return `x${multiplier.toLocaleString('en-US', { maximumFractionDigits: 2 })}`;
}

export function formatPercentageChange(multiplier: number): string {
  const percentage = Math.round((multiplier - 1) * 1000) / 10;

  return percentage < 0 ? `−${Math.abs(percentage)}%` : `+${percentage}%`;
}
