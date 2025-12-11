import asyncio
import websockets
import json
import database

# Initialize DB on startup
database.init_db()

clients = set()

async def handler(websocket):
    global clients
    clients.add(websocket)
    print(f"➕ Cliente conectado. Total: {len(clients)}")
    
    try:
        # Send history on connection
        history = database.get_last_messages()
        for msg in history:
            await websocket.send(json.dumps(msg))
            
        async for message in websocket:
            try:
                data = json.loads(message)
                print("📩 Mensaje recibido:", data)
                
                # Verify structure
                if data.get('type') == 'chat' and data.get('user') and data.get('text'):
                    # Save to DB
                    database.save_message(data['user'], data['text'])
                    
                    # Broadcast to all
                    # Use a copy of clients set to avoid "Set changed size during iteration" error
                    disconnected_clients = set()
                    message_json = json.dumps(data)
                    
                    for client in list(clients):
                        try:
                            await client.send(message_json)
                        except websockets.exceptions.ConnectionClosed:
                            disconnected_clients.add(client)
                            
                    clients -= disconnected_clients
            except json.JSONDecodeError:
                print("⚠️ Error decodificando JSON:", message)
                
    except websockets.exceptions.ConnectionClosed:
        pass
    finally:
        clients.discard(websocket)
        print(f"➖ Cliente desconectado. Total: {len(clients)}")

async def main():
    async with websockets.serve(handler, "0.0.0.0", 8000):
        print("🚀 Servidor WebSocket en ws://localhost:8000")
        await asyncio.Future()  # run forever

if __name__ == "__main__":
    asyncio.run(main())
