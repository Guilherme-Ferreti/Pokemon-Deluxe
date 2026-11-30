type RouteParameters = {
  'auth.web.login.create': never;
  'auth.web.login.store': never;
  'auth.web.registration.create': never;
  'auth.web.registration.store': never;
  'auth.web.logout': never;
  'battle.web.show': never;
  'battle.web.turn': never;
  'battle.web.send-out': never;
  'battle.web.switch': never;
  'battle.web.throw-ball': never;
  'battle.web.forfeit': never;
  'battle-tower.web.index': never;
  'battle-tower.web.runs.store': never;
  'battle-tower.web.runs.climb': never;
  'battle-tower.web.runs.reorder': never;
  'battle-tower.web.runs.destroy': never;
  'dashboard.web.home': never;
  'dex.web.pokedex.index': never;
  'dex.web.pokedex.show': {
    species: string | number;
  };
  'dex.web.attackdex.index': never;
  'dex.api.species.autocomplete': never;
  'exploration.web.index': never;
  'exploration.web.show': {
    area: string | number;
  };
  'exploration.web.battle': never;
  'exploration.web.explore': {
    area: string | number;
  };
  'inventory.web.index': never;
  'inventory.web.xp-share': never;
  'missions.web.index': never;
  'missions.web.claim': {
    userMission: string | number;
  };
  'missions.web.reroll': {
    userMission: string | number;
  };
  'notifications.web.index': never;
  'notifications.web.read': never;
  'pokemon.web.party': never;
  'pokemon.web.party.reorder': never;
  'pokemon.web.box.index': never;
  'pokemon.web.box.show': {
    pokemon: string | number;
  };
  'pokemon.web.nursery': never;
  'pokemon.web.set-active-move': {
    pokemon: string | number;
  };
  'pokemon.web.reorder-active-moves': {
    pokemon: string | number;
  };
  'pokemon.web.teach-tm': {
    pokemon: string | number;
  };
  'pokemon.web.boost': {
    pokemon: string | number;
  };
  'pokemon.web.evolve': {
    pokemon: string | number;
  };
  'pokemon.web.party.add': {
    pokemon: string | number;
  };
  'pokemon.web.party.remove': {
    pokemon: string | number;
  };
  'pokemon.web.party.swap': {
    pokemon: string | number;
  };
  'pokemon.web.lock': {
    pokemon: string | number;
  };
  'pokemon.web.release': {
    pokemon: string | number;
  };
  'pokemon.web.incubators.purchase': {
    incubatorIndex: string | number;
  };
  'pokemon.web.incubators.place-egg': {
    incubatorIndex: string | number;
  };
  'pokemon.web.incubators.hatch-egg': {
    incubatorIndex: string | number;
  };
  'pokemon.web.incubators.catch-pokemon': {
    incubatorIndex: string | number;
  };
  'public.web.home': never;
  'shop.web.index': never;
  'shop.web.buy': never;
  'trainers.web.index': never;
  'trainers.web.challenge': {
    trainer: string | number;
  };
  'trainers.web.gyms.index': never;
  'trainers.web.elite-four.continue': never;
  'trainers.web.elite-four.quit': never;
  'trainers.web.elite-four.start': {
    region: string | number;
  };
  'trainers.web.gyms.challenge': {
    trainer: string | number;
  };
  'trading.web.index': never;
  'trading.web.mine': never;
  'trading.web.listings.store': never;
  'trading.web.listings.show': {
    listing: string | number;
  };
  'trading.web.listings.destroy': {
    listing: string | number;
  };
  'trading.web.offers.store': {
    listing: string | number;
  };
  'trading.web.offers.destroy': {
    offer: string | number;
  };
  'trading.web.offers.accept': {
    offer: string | number;
  };
  'trading.web.offers.decline': {
    offer: string | number;
  };
  'social.web.players.index': never;
  'social.web.players.show': {
    user: string | number;
  };
  'storage.local.upload': {
    path: string | number;
  };
};
export function hasRoute(name: string): name is keyof RouteParameters {
  return Object.prototype.hasOwnProperty.call(routes, name);
}
export function route<T extends keyof RouteParameters>(
  name: T,
  parameters?: [RouteParameters[T]] extends [never]
    ? Record<string, never>
    : RouteParameters[T],
  absolute: boolean = false,
): string {
  if (!Object.prototype.hasOwnProperty.call(routes, name)) {
    throw new Error(`Route "${name}" not found.`);
  }

  let url: string = '/' + routes[name];

  if (parameters) {
    for (const [key, value] of Object.entries(parameters)) {
      url = url.replace(`{${key}}`, String(value));
    }
  }

  if (absolute) {
    url = window.location.origin + url;
  }

  return url;
}
const routes = {
  'auth.web.login.create': 'login',
  'auth.web.login.store': 'login',
  'auth.web.registration.create': 'registration',
  'auth.web.registration.store': 'registration',
  'auth.web.logout': 'logout',
  'battle.web.show': 'battle',
  'battle.web.turn': 'battle/turn',
  'battle.web.send-out': 'battle/send-out',
  'battle.web.switch': 'battle/switch',
  'battle.web.throw-ball': 'battle/throw-ball',
  'battle.web.forfeit': 'battle/forfeit',
  'battle-tower.web.index': 'battle-tower',
  'battle-tower.web.runs.store': 'battle-tower/runs',
  'battle-tower.web.runs.climb': 'battle-tower/runs/climb',
  'battle-tower.web.runs.reorder': 'battle-tower/runs/order',
  'battle-tower.web.runs.destroy': 'battle-tower/runs',
  'dashboard.web.home': 'dashboard',
  'dex.web.pokedex.index': 'pokedex',
  'dex.web.pokedex.show': 'pokedex/{species}',
  'dex.web.attackdex.index': 'attackdex',
  'dex.api.species.autocomplete': 'dex/api/species/autocomplete',
  'exploration.web.index': 'explore',
  'exploration.web.show': 'explore/{area}',
  'exploration.web.battle': 'explore/battle',
  'exploration.web.explore': 'explore/{area}',
  'inventory.web.index': 'inventory',
  'inventory.web.xp-share': 'inventory/xp-share',
  'missions.web.index': 'missions',
  'missions.web.claim': 'missions/{userMission}/claim',
  'missions.web.reroll': 'missions/{userMission}/reroll',
  'notifications.web.index': 'notifications',
  'notifications.web.read': 'notifications/read',
  'pokemon.web.party': 'your-pokemon/party',
  'pokemon.web.party.reorder': 'your-pokemon/party/order',
  'pokemon.web.box.index': 'your-pokemon/box',
  'pokemon.web.box.show': 'your-pokemon/box/{pokemon}',
  'pokemon.web.nursery': 'your-pokemon/nursery',
  'pokemon.web.set-active-move': 'your-pokemon/{pokemon}/active-moves',
  'pokemon.web.reorder-active-moves':
    'your-pokemon/{pokemon}/active-moves/order',
  'pokemon.web.teach-tm': 'your-pokemon/{pokemon}/teach-tm',
  'pokemon.web.boost': 'your-pokemon/{pokemon}/boost',
  'pokemon.web.evolve': 'your-pokemon/{pokemon}/evolve',
  'pokemon.web.party.add': 'your-pokemon/{pokemon}/party',
  'pokemon.web.party.remove': 'your-pokemon/{pokemon}/party',
  'pokemon.web.party.swap': 'your-pokemon/{pokemon}/party/swap',
  'pokemon.web.lock': 'your-pokemon/{pokemon}/lock',
  'pokemon.web.release': 'your-pokemon/{pokemon}',
  'pokemon.web.incubators.purchase':
    'your-pokemon/incubator/{incubatorIndex}/purchase',
  'pokemon.web.incubators.place-egg':
    'your-pokemon/incubator/{incubatorIndex}/place-egg',
  'pokemon.web.incubators.hatch-egg':
    'your-pokemon/incubator/{incubatorIndex}/hatch-egg',
  'pokemon.web.incubators.catch-pokemon':
    'your-pokemon/incubator/{incubatorIndex}/catch-pokemon',
  'public.web.home': '',
  'shop.web.index': 'shop',
  'shop.web.buy': 'shop/buy',
  'trainers.web.index': 'trainers',
  'trainers.web.challenge': 'trainers/{trainer}/challenge',
  'trainers.web.gyms.index': 'gyms',
  'trainers.web.elite-four.continue': 'gyms/elite-four/continue',
  'trainers.web.elite-four.quit': 'gyms/elite-four',
  'trainers.web.elite-four.start': 'gyms/{region}/elite-four',
  'trainers.web.gyms.challenge': 'gyms/{trainer}/challenge',
  'trading.web.index': 'trading',
  'trading.web.mine': 'trading/mine',
  'trading.web.listings.store': 'trading/listings',
  'trading.web.listings.show': 'trading/listings/{listing}',
  'trading.web.listings.destroy': 'trading/listings/{listing}',
  'trading.web.offers.store': 'trading/listings/{listing}/offers',
  'trading.web.offers.destroy': 'trading/offers/{offer}',
  'trading.web.offers.accept': 'trading/offers/{offer}/accept',
  'trading.web.offers.decline': 'trading/offers/{offer}/decline',
  'social.web.players.index': 'players',
  'social.web.players.show': 'players/{user}',
  'storage.local.upload': 'storage/{path}',
};
