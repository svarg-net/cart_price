FROM node:20-alpine

WORKDIR /app

# Копируем только package.json для кэширования слоя
COPY package.json ./
RUN npm install

# Копируем остальной код
COPY . .

EXPOSE 3000

CMD ["npm", "run", "dev"]